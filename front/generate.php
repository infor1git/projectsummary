<?php
include ("../../../inc/includes.php");

Session::checkLoginUser();
Session::checkCSRF($_GET);

$projects_id = $_GET['projects_id'] ?? 0;
$report_type = $_GET['type'] ?? 'summary';

if (!$projects_id) Html::displayErrorAndDie("ID do projeto não fornecido.");

$project = new Project();
if (!$project->getFromDB($projects_id)) Html::displayErrorAndDie("Projeto não encontrado no banco de dados.");
$project->check($projects_id, READ);

// 1. Carrega as Configurações
$config = new PluginProjectsummaryConfig();
$config->getFromDB(1);
$ai_provider = $config->fields['ai_provider'] ?? 'gemini';
$api_key = $config->fields['api_key'] ?? '';
$logo_file = $config->fields['logo'] ?? '';

if ($report_type === 'status') {
    $custom_prompt = $config->fields['prompt_status'] ?? '';
    $pdfTitle = 'Status Report';
} else {
    $custom_prompt = $config->fields['prompt'] ?? '';
    $pdfTitle = 'Sumário Executivo';
}

// Extração de dados
$projectName = $project->fields['name'];
$projectContentPlain = strip_tags(html_entity_decode($project->fields['content'] ?? ''));
$projectCommentPlain = strip_tags(html_entity_decode($project->fields['comment'] ?? ''));
$projectStatus = Dropdown::getDropdownName('glpi_projectstates', $project->fields['projectstates_id']) ?: 'Não definido';
$projectPercent = $project->fields['percent_done'];

global $DB;
$tasks = [];
$statusCounts = [];

$iterator = $DB->request(['FROM' => 'glpi_projecttasks', 'WHERE' => ['projects_id' => $projects_id]]);
foreach ($iterator as $row) {
    $statusName = Dropdown::getDropdownName('glpi_projectstates', $row['projectstates_id']) ?: 'Não definido';
    
    $tasks[] = [
        'name'    => $row['name'],
        'status'  => $statusName,
        'percent' => $row['percent_done'],
        'comment' => strip_tags(html_entity_decode($row['comment'] ?? ''))
    ];

    if (!isset($statusCounts[$statusName])) {
        $statusCounts[$statusName] = 0;
    }
    $statusCounts[$statusName]++;
}

// 2. Chama a IA
$aiResponseHtml = PluginProjectsummaryAi::generateSummary(
    $projectName, $projectStatus, $projectPercent, $projectContentPlain, $projectCommentPlain, $tasks, $ai_provider, $api_key, $custom_prompt
);

// 3. Geração do Gráfico via QuickChart.io
$chartHtml = "";
if ($report_type === 'status' && !empty($statusCounts)) {
    $labels = json_encode(array_keys($statusCounts));
    $data = json_encode(array_values($statusCounts));
    
    $chartConfig = "{
        type: 'doughnut',
        data: {
            labels: {$labels},
            datasets: [{ data: {$data} }]
        },
        options: {
            plugins: {
                datalabels: { color: '#fff', font: { weight: 'bold', size: 14 } },
                legend: { position: 'bottom' }
            }
        }
    }";
    
    $encodedConfig = urlencode($chartConfig);
    $chartUrl = "https://quickchart.io/chart?w=500&h=300&c={$encodedConfig}";
    
    $chartImageContext = stream_context_create(['http' => ['timeout' => 5]]);
    $chartImageContent = @file_get_contents($chartUrl, false, $chartImageContext);
    
    if ($chartImageContent !== false) {
        $chartBase64 = 'data:image/png;base64,' . base64_encode($chartImageContent);
        $chartHtml = "<div class='chart-box'>
                        <h3>Distribuição de Tarefas</h3>
                        <img src='{$chartBase64}' style='max-width: 400px; height: auto;'>
                      </div>";
    }
}

$userName = getUserName(Session::getLoginUserID());
$dataCriacao = date('d/m/Y H:i');

// Logo Header (Base64)
$logoHtml = '';
if (!empty($logo_file)) {
    $logoPath = GLPI_ROOT . '/plugins/projectsummary/pics/' . $logo_file;
    if (file_exists($logoPath)) {
        $logoData = base64_encode(file_get_contents($logoPath));
        $logoMime = mime_content_type($logoPath);
        $logoHtml = "<img src='data:{$logoMime};base64,{$logoData}'>";
    }
}

// --- 4. GERAÇÃO VIA DOMPDF ---
require_once GLPI_ROOT . '/plugins/projectsummary/dompdf/autoload.inc.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true); 
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);

// HTML com CSS Ajustado
$html = "
<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <style>
        @page {
            margin: 150px 40px 60px 40px; 
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11pt;
            color: #333;
            line-height: 1.6;
        }

        header {
            position: fixed;
            top: -120px;
            left: 0;
            right: 0;
            text-align: center;
            border-bottom: 2px solid #005A9C;
            padding-bottom: 15px;
        }

        header img {
            max-height: 50px;
            margin-bottom: 10px;
        }

        header .header-title {
            color: #005A9C;
            font-size: 20pt;
            font-weight: bold;
            margin: 0;
            line-height: 1;
        }

        /* Rodapé alinhado à esquerda para não sobrepor a numeração na direita */
        footer {
            position: fixed;
            bottom: -40px;
            left: 0;
            right: 0;
            text-align: left;
            font-size: 9pt;
            color: #777;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        th, td {
            border: 1px solid #d4d4d4;
            padding: 10px;
            text-align: left;
            font-size: 10pt;
        }

        th {
            background-color: #f4f6f8;
            color: #005A9C;
            font-weight: bold;
        }

        tr {
            page-break-inside: avoid;
        }

        h2, h3 {
            color: #005A9C;
            margin-top: 30px;
        }

        .meta-info {
            text-align: center;
            font-size: 10pt;
            color: #666;
            margin-bottom: 30px;
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
        }

        .chart-box {
            text-align: center;
            margin-top: 40px;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

    <header>
        {$logoHtml}
        <div class='header-title'>{$pdfTitle}</div>
    </header>

    <footer>
        Gerado por <strong>{$userName}</strong> via Módulo de Gestão de Projetos do GLPI
    </footer>

    <main>
        <div class='meta-info'>
            <strong>Projeto:</strong> {$projectName}<br>
            <strong>Data do Relatório:</strong> {$dataCriacao}
        </div>
        
        {$aiResponseHtml}
        
        {$chartHtml}
    </main>

</body>
</html>";

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');

// Primeiro renderizamos o documento todo para o sistema calcular o total de páginas
$dompdf->render();

// --- INJEÇÃO DE PAGINAÇÃO (MÉTODO CANVAS ALINHADO) ---
$canvas = $dompdf->getCanvas();
$fontMetrics = $dompdf->getFontMetrics();
$font = $fontMetrics->getFont('Helvetica', 'normal');

// O eixo Y foi alterado de "-35" para "-27" para descer o texto e alinhar com o HTML
$canvas->page_text(460, $canvas->get_height() - 27, "Página {PAGE_NUM} de {PAGE_COUNT}", $font, 9, array(0.46, 0.46, 0.46));
// ---------------------------------------------

// 5. Finalização e Salvamento
$prefix = ($report_type === 'status') ? 'statusreport_' : 'sumario_';
$pdfOutput = $dompdf->output();
$filename = $prefix . $projects_id . '_' . time() . '.pdf';
$pdfDirectory = GLPI_DOC_DIR . '/PDF/';
if (!is_dir($pdfDirectory)) mkdir($pdfDirectory, 0777, true);
file_put_contents($pdfDirectory . $filename, $pdfOutput);

$doc = new Document();
$doc_id = $doc->add([
    'name'          => $pdfTitle . ' (' . date('d/m/Y') . ')',
    'filepath'      => 'PDF/' . $filename,
    'filename'      => $filename,
    'mime'          => 'application/pdf',
    'users_id'      => Session::getLoginUserID(),
    'documentcategories_id' => 0 
]);

if ($doc_id) {
    $docItem = new Document_Item();
    $docItem->add(['documents_id' => $doc_id, 'itemtype' => 'Project', 'items_id' => $projects_id]);
}

Html::redirect($CFG_GLPI['root_doc'] . "/front/project.form.php?id=" . $projects_id . "&forcetab=PluginProjectsummaryProject$1");