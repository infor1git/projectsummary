<?php

function plugin_projectsummary_install() {
    global $DB;

    // Verifica se a tabela de configurações já existe
    if (!$DB->tableExists('glpi_plugin_projectsummary_configs')) {
        $query = "CREATE TABLE `glpi_plugin_projectsummary_configs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `ai_provider` varchar(50) NOT NULL DEFAULT 'gemini',
            `api_key` varchar(255) DEFAULT NULL,
            `logo` varchar(255) DEFAULT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
        
        $DB->queryOrDie($query, "Erro ao criar tabela de configuração do Project Summary");

        // Insere a linha de configuração padrão
        $DB->query("INSERT INTO `glpi_plugin_projectsummary_configs` (`id`, `ai_provider`, `api_key`, `logo`) VALUES (1, 'gemini', '', '')");
    }
    
    // Cria a pasta de imagens se não existir
    $pics_dir = GLPI_ROOT . '/plugins/projectsummary/pics';
    if (!is_dir($pics_dir)) {
        mkdir($pics_dir, 0777, true);
    }

    return true;
}

function plugin_projectsummary_uninstall() {
    global $DB;
    // Apaga a tabela de configurações ao desinstalar o plugin
    if ($DB->tableExists('glpi_plugin_projectsummary_configs')) {
        $DB->dropTable('glpi_plugin_projectsummary_configs');
    }
    return true;
}