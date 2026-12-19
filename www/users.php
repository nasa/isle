<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if ($_POST) {
    if (isset($_POST['id'])) {
        if (!Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
            if ($_POST['id'] != Service::getUser()->id) {
                throw new \Exception('You are not authorized to edit other users.');
            }
            if (isset($_POST['role'])) {
                if ($_POST['role'] != Service::getUser()->role->value) {
                    throw new \Exception('You are not authorized to change roles.');
                }
            } else {
                $_POST['role'] = Service::getUser()->role->value;
            }
        }
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteUser($_POST['id']);
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'User deleted successfully';
        } else {
            try {
                Service::editUser(DataModels\User::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'User updated successfully';
                unset($_SESSION['post']);
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`user&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        if (!Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
            throw new \Exception('You are not authorized to add users.');
        }
        try {
            Service::addUser(DataModels\User::from($_POST));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'User added successfully';
            unset($_SESSION['post']);
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`user`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
    exit;
}

if (!Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
    throw new \Exception('You are not authorized to view this page.');
}

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/users.php';
require __DIR__ . '/includes/views/footer.php';
