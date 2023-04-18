<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if ($_POST) {
    if (!Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
       throw new \Exception('You are not authorized to edit assets.');
    }
    if (isset($_POST['id'])) {
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteAsset(DataModels\Asset::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Asset deleted successfully';
        } else {
            try {
                Service::editAsset(DataModels\Asset::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Asset updated successfully';
                unset($_SESSION['post']);
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`asset&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        try {
            Service::addAsset(DataModels\Asset::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Asset added successfully';
            unset($_SESSION['post']);
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`asset`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/assets.php';
require __DIR__ . '/includes/views/footer.php';
