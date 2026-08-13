<?php
if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

class PluginProjectsummaryConfig extends CommonDBTM {
    
    static protected $notable = false;

    static function getTypeName($nb = 0) {
        return 'Configuração de Relatórios de Projeto';
    }

    function showForm($id, $options = []) {
        global $CFG_GLPI;

        $this->getFromDB($id);

        echo "<form action='" . $CFG_GLPI["root_doc"] . "/plugins/projectsummary/front/config.form.php' method='post' enctype='multipart/form-data'>";
        echo "<div class='center'><table class='tab_cadre_fixe'>";
        echo "<tr><th colspan='2'>Configurações do Gerador de Relatórios (IA)</th></tr>";
        
        echo "<input type='hidden' name='_glpi_csrf_token' value='" . Session::getNewCSRFToken() . "'>";
        echo "<input type='hidden' name='id' value='1'>";

        echo "<tr class='tab_bg_1'>";
        echo "<td width='30%'>Provedor de Inteligência Artificial:</td>";
        echo "<td>";
        $providers = [
            'gemini'     => 'Google Gemini (Recomendado)',
            'openai'     => 'OpenAI (ChatGPT)',
            'claude'     => 'Anthropic Claude',
            'perplexity' => 'Perplexity AI',
            'deepseek'   => 'DeepSeek'
        ];
        Dropdown::showFromArray('ai_provider', $providers, ['value' => $this->fields['ai_provider']]);
        echo "</td></tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td>Token / API Key da IA escolhida:</td>";
        echo "<td><input type='text' name='api_key' value='" . Html::cleanInputText($this->fields['api_key']) . "' size='60' autocomplete='off'></td>";
        echo "</tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td>Prompt Base para o <strong>Sumário Executivo</strong>:<br><small>Instruções de como a IA deve analisar os dados.<br><b style='color:#005A9C;'>Nota:</b> A exigência de saída em HTML já está embutida de forma fixa no sistema, foque apenas no tom e conteúdo.</small></td>";
        echo "<td><textarea name='prompt' style='width: 90%; height: 120px; padding: 10px;'>" . Html::cleanInputText($this->fields['prompt'] ?? '') . "</textarea></td>";
        echo "</tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td>Prompt Base para o <strong>Status Report</strong>:<br><small>Instruções de como a IA deve analisar os dados das tarefas e andamento.<br><b style='color:#005A9C;'>Nota:</b> A exigência de saída em HTML já está embutida de forma fixa no sistema.</small></td>";
        echo "<td><textarea name='prompt_status' style='width: 90%; height: 120px; padding: 10px;'>" . Html::cleanInputText($this->fields['prompt_status'] ?? '') . "</textarea></td>";
        echo "</tr>";

        echo "<tr class='tab_bg_1'>";
        echo "<td>Logomarca para o Cabeçalho do PDF:<br><small>(Recomendado: JPG ou PNG, fundo transparente)</small></td>";
        echo "<td>";
        if (!empty($this->fields['logo'])) {
            $logo_url = $CFG_GLPI["root_doc"] . "/plugins/projectsummary/pics/" . $this->fields['logo'];
            echo "<img src='{$logo_url}' style='max-height: 60px; margin-bottom: 10px; border: 1px solid #ccc; padding: 5px; background: #fff;'><br>";
            echo "<input type='checkbox' name='remove_logo' value='1'> Remover logomarca atual<br><br>";
        }
        echo "<input type='file' name='logo_file' accept='image/png, image/jpeg'>";
        echo "</td></tr>";

        echo "<tr class='tab_bg_2'><td colspan='2' class='center'>";
        echo "<input type='submit' name='update' value='" . _sx('button', 'Save') . "' class='btn btn-primary'>";
        echo "</td></tr>";

        echo "</table></div>";
        echo "</form>";
    }
}