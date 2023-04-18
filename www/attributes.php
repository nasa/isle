<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if ($_POST) {
    if (!Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
        throw new \Exception('You are not authorized to edit attributes.');
    }

    if (isset($_POST['id'])) {
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteAttribute(DataModels\Attribute::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Attribute deleted successfully';
        } else {
            try {
                Service::editAttribute(DataModels\Attribute::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Attribute updated successfully';
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`attribute&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        try {
            Service::addAttribute(DataModels\Attribute::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Attribute added successfully';
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`attribute`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/attributes.php';
require __DIR__ . '/includes/views/footer.php';
