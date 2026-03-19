<?php
include ("../../../inc/includes.php");

Session::checkRight("config", UPDATE);
$config = new PluginProjectsummaryConfig();

if (isset($_POST['update'])) {
    
    // Tratamento de exclusão
    if (isset($_POST['remove_logo']) && $_POST['remove_logo'] == 1) {
        $_POST['logo'] = '';
    } 
    // Tratamento de Upload
    else if (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] != UPLOAD_ERR_NO_FILE) {
        
        if ($_FILES['logo_file']['error'] !== UPLOAD_ERR_OK) {
            Session::addMessageAfterRedirect("Erro nativo do PHP no upload (Código: " . $_FILES['logo_file']['error'] . ")", false, ERROR);
        } else {
            $upload_dir = GLPI_ROOT . '/plugins/projectsummary/pics/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $new_name = 'logo_' . time() . '.' . $ext;
                
                // Tenta mover o arquivo. Se falhar, é permissão do Linux
                if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $upload_dir . $new_name)) {
                    $_POST['logo'] = $new_name; 
                } else {
                    Session::addMessageAfterRedirect("Erro de Permissão: O servidor web não tem permissão para gravar na pasta 'pics/'.", false, ERROR);
                }
            } else {
                Session::addMessageAfterRedirect("Formato inválido. Use JPG ou PNG.", false, ERROR);
            }
        }
    }

    if ($config->update($_POST)) {
        Session::addMessageAfterRedirect("Configurações salvas.", true, INFO);
    } else {
        Session::addMessageAfterRedirect("Erro ao salvar no banco.", false, ERROR);
    }
    
    Html::back();
} else {
    Html::header('Configurações do Plugin', $_SERVER['PHP_SELF'], "config", "plugins");
    $config->showForm(1);
    Html::footer();
}