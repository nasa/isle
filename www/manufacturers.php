<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if ($_POST) {
    if (!Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
        throw new \Exception('You are not authorized to edit manufacturers.');
    }

    if (isset($_POST['id'])) {
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteManufacturer(DataModels\Manufacturer::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Manufacturer deleted successfully';
        } else {
            try {
                Service::editManufacturer(DataModels\Manufacturer::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Manufacturer updated successfully';
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`manufacturer&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        try {
            Service::addManufacturer(DataModels\Manufacturer::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Manufacturer added successfully';
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`manufacturer`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/manufacturers.php';
require __DIR__ . '/includes/views/footer.php';
