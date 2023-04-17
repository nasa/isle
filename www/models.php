<?php

namespace NASA\ISLE;

require_once 'includes/config.php';

if ($_POST) {
    if (!Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
       throw new \Exception('You are not authorized to edit asset models.');
    }
    if (isset($_POST['id'])) {
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteModel(DataModels\Model::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Model deleted successfully';
        } else {
            try {
                Service::editModel(DataModels\Model::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Model updated successfully';
                unset($_SESSION['post']);
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`model&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        try {
            Service::addModel(DataModels\Model::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Model added successfully';
            unset($_SESSION['post']);
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`model`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require_once 'includes/views/layouts/pagestart.php';
require_once 'includes/views/models.php';
require_once 'includes/views/layouts/pageend.php';
