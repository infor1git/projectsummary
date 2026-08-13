<?php
include ("../../../inc/includes.php");

Session::checkLoginUser();
Session::checkCSRF($_GET);

$docid = $_GET['docid'] ?? 0;
$projects_id = $_GET['projects_id'] ?? 0;

if (!$docid || !$projects_id) {
    Html::displayErrorAndDie("Parâmetros inválidos.");
}

$doc = new Document();
if ($doc->getFromDB($docid)) {
    $current_user = Session::getLoginUserID();
    $is_superadmin = Session::haveRight('config', UPDATE);

    // Validação dupla de segurança
    if ($is_superadmin || $doc->fields['users_id'] == $current_user) {
        // O GLPI cuida de apagar os vínculos e o arquivo físico quando fazemos um purge (1)
        $doc->delete(['id' => $docid], 1); 
        Session::addMessageAfterRedirect("Relatório excluído com sucesso.", true, INFO);
    } else {
        Session::addMessageAfterRedirect("Você não tem permissão para excluir este relatório.", false, ERROR);
    }
}

// Retorna para a aba do projeto
Html::redirect($CFG_GLPI['root_doc'] . "/front/project.form.php?id=" . $projects_id . "&forcetab=PluginProjectsummaryProject$1");