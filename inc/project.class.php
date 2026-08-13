<?php
if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginProjectsummaryProject extends CommonGLPI {

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
        if ($item->getType() == 'Project') {
            return __('Relatórios de Projeto', 'projectsummary');
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
        if ($item->getType() == 'Project') {
            $projects_id = $item->getID();
            self::showSummaryInterface($projects_id);
            return true;
        }
        return false;
    }

    public static function showSummaryInterface($projects_id) {
        global $CFG_GLPI, $DB;

        $token = Session::getNewCSRFToken();
        $generate_url = $CFG_GLPI["root_doc"] . "/plugins/projectsummary/front/generate.php?projects_id={$projects_id}&_glpi_csrf_token={$token}";

        echo "<style>
        #summary-loader { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.9); z-index: 9999; flex-direction: column; justify-content: center; align-items: center; text-align: center; }
        .loader-spinner { border: 6px solid #f3f3f3; border-top: 6px solid #005A9C; border-radius: 50%; width: 60px; height: 60px; animation: spin 1s linear infinite; margin-bottom: 20px;}
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        </style>";

        echo "<div id='summary-loader'>
                <div class='loader-spinner'></div>
                <h3 style='color: #005A9C;'>Analisando o projeto e gerando o relatório com IA...</h3>
                <p>Por favor, não feche esta janela. Isso pode levar de 5 a 15 segundos.</p>
              </div>";

        echo "<script>
        function showSummaryLoader() {
            document.getElementById('summary-loader').style.display = 'flex';
        }
        </script>";

        echo "<div class='center'>";
        echo "<table class='tab_cadre_fixe'>";
        
        echo "<tr><th colspan='4'>Gerenciamento de Relatórios do Projeto</th></tr>";
        echo "<tr class='tab_bg_1'>";
        echo "<td colspan='4' class='center'>";
        
        // Botão de Sumário
        echo "<a href='{$generate_url}&type=summary' onclick='showSummaryLoader();' class='btn btn-primary' style='margin: 15px;'>";
        echo "<i class='fas fa-file-pdf'></i> Gerar Sumário Executivo";
        echo "</a>";

        // Botão de Status Report
        echo "<a href='{$generate_url}&type=status' onclick='showSummaryLoader();' class='btn btn-success' style='margin: 15px;'>";
        echo "<i class='fas fa-file-pdf'></i> Gerar Status Report";
        echo "</a>";
        
        echo "</td>";
        echo "</tr>";

        echo "<tr><th colspan='4'>Relatórios Gerados Anteriormente</th></tr>";
        echo "<tr>";
        echo "<th>ID</th>";
        echo "<th>Nome do Documento</th>";
        echo "<th>Data de Criação</th>";
        echo "<th>Ação</th>";
        echo "</tr>";
        
        $iterator = $DB->request([
            'SELECT'     => ['glpi_documents.*'],
            'FROM'       => 'glpi_documents',
            'INNER JOIN' => [
                'glpi_documents_items' => [
                    'ON' => [
                        'glpi_documents_items' => 'documents_id',
                        'glpi_documents'       => 'id'
                    ]
                ]
            ],
            'WHERE'      => [
                'glpi_documents_items.itemtype' => 'Project',
                'glpi_documents_items.items_id' => $projects_id,
                'OR' => [
                    ['glpi_documents.name' => ['LIKE', 'Sumário Executivo%']],
                    ['glpi_documents.name' => ['LIKE', 'Status Report%']]
                ]
            ],
            'ORDER'      => 'glpi_documents.date_creation DESC'
        ]);

        $count = 0;
        $current_user = Session::getLoginUserID();
        $is_superadmin = Session::haveRight('config', UPDATE);

        foreach ($iterator as $doc) {
            $count++;
            $docUrl = $CFG_GLPI["root_doc"] . "/front/document.send.php?docid=" . $doc['id'];
            $dataFormatada = date('d/m/Y H:i', strtotime($doc['date_creation']));
            
            $can_delete = ($is_superadmin || $doc['users_id'] == $current_user);
            
            echo "<tr class='tab_bg_1'>";
            echo "<td class='center'>{$doc['id']}</td>";
            echo "<td><i class='fas fa-file-pdf' style='color: #d32f2f;'></i> {$doc['name']}</td>";
            echo "<td class='center'>{$dataFormatada}</td>";
            echo "<td class='center'>";
            echo "<a href='{$docUrl}' target='_blank' class='btn btn-sm btn-secondary'>Baixar</a>";
            
            if ($can_delete) {
                $deleteUrl = $CFG_GLPI["root_doc"] . "/plugins/projectsummary/front/delete.php?docid=" . $doc['id'] . "&projects_id=" . $projects_id . "&_glpi_csrf_token=" . $token;
                echo "<a href='{$deleteUrl}' class='btn btn-sm btn-danger' style='margin-left: 5px;' onclick='return confirm(\"Tem certeza que deseja excluir este PDF do servidor?\");'>Excluir</a>";
            }
            
            echo "</td>";
            echo "</tr>";
        }

        if ($count == 0) {
            echo "<tr class='tab_bg_1'><td colspan='4' class='center'>Nenhum relatório gerado ainda.</td></tr>";
        }

        echo "</table></div>";
    }
}