<?php
include ("../../../inc/includes.php");

Session::checkLoginUser();
Session::checkCSRF($_GET);

$projects_id = $_GET['projects_id'] ?? 0;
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

// Extração de dados
$projectName = $project->fields['name'];
$projectContentPlain = strip_tags(html_entity_decode($project->fields['content'] ?? ''));
$projectStatus = Dropdown::getDropdownName('glpi_projectstates', $project->fields['projectstates_id']) ?: 'Não definido';
$projectPercent = $project->fields['percent_done'];

global $DB;
$tasks = [];
$iterator = $DB->request(['FROM' => 'glpi_projecttasks', 'WHERE' => ['projects_id' => $projects_id]]);
foreach ($iterator as $row) {
    $tasks[] = [
        'name'    => $row['name'],
        'status'  => Dropdown::getDropdownName('glpi_projectstates', $row['projectstates_id']) ?: 'Não definido',
        'percent' => $row['percent_done']
    ];
}

// 2. Chama a IA
$aiResponseHtml = PluginProjectsummaryAi::generateSummary(
    $projectName, $projectStatus, $projectPercent, $projectContentPlain, $tasks, $ai_provider, $api_key
);

$userName = getUserName(Session::getLoginUserID());
$dataCriacao = date('d/m/Y H:i');

// --- 3. Geração via TCPDF (Método Nativo de Imagem) ---
$pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Plugin Project Summary');
$pdf->SetAuthor($userName);
$pdf->SetTitle('Sumário Executivo de Projeto');

$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetMargins(15, 20, 15); // Margens: Esquerda, Topo, Direita
$pdf->AddPage();

// --- INSERÇÃO DA LOGO (DIRETO NO PDF) ---
if (!empty($logo_file)) {
    $logoPath = GLPI_ROOT . '/plugins/projectsummary/pics/' . $logo_file;
    if (file_exists($logoPath)) {
        /**
         * Image(arquivo, x, y, largura, altura, tipo, link, alinhamento, resize, dpi, palign)
         * Centralizado no topo (palign = 'C')
         */
        $pdf->Image($logoPath, '', 15, 0, 25, '', '', 'T', false, 300, 'C', false, false, 0, false, false, false);
        $pdf->Ln(25); // Pula espaço após a imagem
    }
}

// --- MONTAGEM DO CORPO DO PDF ---
$pdfHtml = "
<h1 style='color: #005A9C; text-align: center; font-size: 20pt;'>Sumário Executivo de Projeto</h1>
<p style='text-align: center; font-size: 10pt;'><strong>Projeto:</strong> {$projectName} | <strong>Data:</strong> {$dataCriacao}</p>
<hr>
<br><br>
<div style='font-family: Helvetica, sans-serif; font-size: 11pt; line-height: 1.6; color: #333;'>
    {$aiResponseHtml}
</div>
<br><br>
<hr>
<div style='text-align: center; font-size: 8pt; color: #777;'>
    Gerado por <strong>{$userName}</strong> via Módulo de Gestão de Projeto do GLPI
</div>";

$pdf->writeHTML($pdfHtml, true, false, true, false, '');

// 4. Finalização e Salvamento
$pdfOutput = $pdf->Output('sumario.pdf', 'S');
$filename = 'sumario_' . $projects_id . '_' . time() . '.pdf';
$pdfDirectory = GLPI_DOC_DIR . '/PDF/';
if (!is_dir($pdfDirectory)) mkdir($pdfDirectory, 0777, true);
file_put_contents($pdfDirectory . $filename, $pdfOutput);

$doc = new Document();
$doc_id = $doc->add([
    'name'          => 'Sumário Executivo de Projeto (' . date('d/m/Y') . ')',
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