<?php

namespace NASA\ISLE;

require_once 'includes/config.php';

if ($_POST) {
    if (!Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
        throw new \Exception('You are not authorized to edit locations.');
    }

    if (isset($_POST['id'])) {
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteLocation(DataModels\Location::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Location deleted successfully';
        } else {
            try {
                Service::editLocation(DataModels\Location::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Location updated successfully';
                unset($_SESSION['post']);
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`location&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        try {
            Service::addLocation(DataModels\Location::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Location added successfully';
            unset($_SESSION['post']);
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`location`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require_once 'includes/views/layouts/pagestart.php';
echo ViewUtility::treePage('locations', 'Location');
require_once 'includes/views/layouts/pageend.php';
