<?php

function plugin_projectsummary_install() {
    global $DB;

    // Se a tabela não existe (instalação do zero)
    if (!$DB->tableExists('glpi_plugin_projectsummary_configs')) {
        $query = "CREATE TABLE `glpi_plugin_projectsummary_configs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `ai_provider` varchar(50) NOT NULL DEFAULT 'gemini',
            `api_key` varchar(255) DEFAULT NULL,
            `logo` varchar(255) DEFAULT NULL,
            `prompt` text DEFAULT NULL,
            `prompt_status` text DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        $DB->queryOrDie($query, "Erro ao criar tabela de configuração do Project Summary");

        $defaultPromptSum = "Aja como um gerente de projetos sênior. Escreva um sumário executivo profissional baseado nos dados abaixo, destacando os objetivos principais e o panorama geral.";
        $defaultPromptStat = "Aja como um gerente de projetos sênior. Escreva um Status Report detalhado focando no andamento atual, gargalos, bloqueios e próximas entregas com base nos dados e comentários abaixo.";
        
        $DB->query("INSERT INTO `glpi_plugin_projectsummary_configs` (`id`, `ai_provider`, `api_key`, `logo`, `prompt`, `prompt_status`) VALUES (1, 'gemini', '', '', '" . addslashes($defaultPromptSum) . "', '" . addslashes($defaultPromptStat) . "')");
    } else {
        // Se a tabela já existe (atualização), adiciona as colunas de prompt preservando os dados
        if (!$DB->fieldExists('glpi_plugin_projectsummary_configs', 'prompt')) {
            $DB->query("ALTER TABLE `glpi_plugin_projectsummary_configs` ADD `prompt` TEXT NULL AFTER `logo`");
            $defaultPromptSum = "Aja como um gerente de projetos sênior. Escreva um sumário executivo profissional baseado nos dados abaixo, destacando os objetivos principais e o panorama geral.";
            $DB->update('glpi_plugin_projectsummary_configs', ['prompt' => $defaultPromptSum], ['id' => 1]);
        }
        
        // Adiciona a coluna para o Status Report se não existir
        if (!$DB->fieldExists('glpi_plugin_projectsummary_configs', 'prompt_status')) {
            $DB->query("ALTER TABLE `glpi_plugin_projectsummary_configs` ADD `prompt_status` TEXT NULL AFTER `prompt`");
            $defaultPromptStat = "Aja como um gerente de projetos sênior. Escreva um Status Report detalhado focando no andamento atual, gargalos, bloqueios e próximas entregas com base nos dados e comentários abaixo.";
            $DB->update('glpi_plugin_projectsummary_configs', ['prompt_status' => $defaultPromptStat], ['id' => 1]);
        }
    }
    
    $pics_dir = GLPI_ROOT . '/plugins/projectsummary/pics';
    if (!is_dir($pics_dir)) {
        mkdir($pics_dir, 0777, true);
    }

    return true;
}

function plugin_projectsummary_uninstall() {
    global $DB;
    if ($DB->tableExists('glpi_plugin_projectsummary_configs')) {
        $DB->dropTable('glpi_plugin_projectsummary_configs');
    }
    return true;
}