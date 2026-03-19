<?php
// Define a versão do plugin
define('PROJECTSUMMARY_VERSION', '1.0.0');

/**
 * Informações do Plugin
 */
function plugin_version_projectsummary() {
    return [
        'name'           => 'Project Summary',
        'version'        => PROJECTSUMMARY_VERSION,
        'author'         => 'INFOR1',
        'license'        => 'GPLv3+',
        'homepage'       => '',
        'requirements'   => [
            'glpi' => [
                'min' => '10.0.0',
                'max' => '10.0.99', 
            ]
        ]
    ];
}

/**
 * Validação de Pré-requisitos
 */
function plugin_projectsummary_check_prerequisites() {
    if (version_compare(GLPI_VERSION, '10.0.0', '<') || version_compare(GLPI_VERSION, '10.1.0', '>=')) {
        echo "Este plugin requer o GLPI versão 10.0.x";
        return false;
    }
    return true;
}

/**
 * Verificação de Configuração
 */
function plugin_projectsummary_check_config() {
    return true;
}

/**
 * Inicialização do Plugin
 */
function plugin_init_projectsummary() {
    global $PLUGIN_HOOKS;

    // Proteção contra CSRF
    $PLUGIN_HOOKS['csrf_compliant']['projectsummary'] = true;

    // Indica qual é a página de configuração do plugin
    $PLUGIN_HOOKS['config_page']['projectsummary'] = 'front/config.form.php';

    // Registra as classes
    Plugin::registerClass('PluginProjectsummaryProject', ['addtabon' => ['Project']]);
    Plugin::registerClass('PluginProjectsummaryConfig'); // Nova classe de configuração
}