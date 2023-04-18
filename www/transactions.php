<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if ($_POST) {
    if (!isset($_POST['type'])) {
        throw new \Exception('Transaction type is required.');
    }
    $type = DataModels\TransactionType::from($_POST['type']);
    if (
        in_array(
            $type,
            [DataModels\TransactionType::CHECK_OUT, DataModels\TransactionType::CHECK_IN]
        )
        && !Service::getUser()->hasRole(DataModels\Role::USER)
    ) {
        throw new \Exception('You are not authorized to check-in or check out assets.');
    }
    if (
        in_array(
            $type,
            [DataModels\TransactionType::RESTRICT, DataModels\TransactionType::UNRESTRICT]
        )
        && !Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)
    ) {
        throw new \Exception('You are not authorized to restrict or unrestrict assets.');
    }
    if (isset($_POST['user'])) {
        if (!Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
            throw new \Exception('You are not authorized to transact for another user');
        }
    } else {
      $_POST['user'] = Service::getUser()->id;
    }
    if ($_POST['id'] ?? false) {
        if (!Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
            throw new \Exception('You are not authorized to edit transactions');
        }
        if (isset($_GET['delete'])) {
            unset($_SESSION['post']);
            Service::deleteTransaction(DataModels\Transaction::validateId($_POST['id']));
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Transaction deleted successfully';
        } else {
            try {
                Service::editTransaction(DataModels\Transaction::from($_POST));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Transaction updated successfully';
                unset($_SESSION['post']);
            } catch (\Exception $e) {
                $_SESSION['js'] = 'ISLE.form(`transaction&id=' . $_POST['id'] . '`);';
                $_SESSION['post'] = $_POST;
                $_SESSION['post']['error'] = $e->getMessage();
            }
        }
    } else {
        unset($_POST['id']);
        if ($_POST['asset'] == 0) {
            switch ($type) {
                case DataModels\TransactionType::CHECK_OUT:
                    $assets = Service::getUserData('cart');
                    break;
                case DataModels\TransactionType::CHECK_IN:
                    $assets = Service::getUserData('returns');
                    break;
                default:
                    throw new \Exception('Asset ID not supplied for restriction');
            }
        } else {
            $assets = [$_POST['asset']];
        }
        try {
            $transactions = [];
            foreach ($assets as $asset) {
                $transactions[] = Service::addTransaction(
                    DataModels\Transaction::from(
                        array_merge($_POST, ['asset' => $asset])
                    )
                );
                switch ($type) {
                    case DataModels\TransactionType::CHECK_OUT:
                        Service::setUserData('cart', array_diff(Service::getUserData('cart'), [$asset]));
                        break;
                    case DataModels\TransactionType::CHECK_IN:
                        Service::setUserData('returns', array_diff(Service::getUserData('returns'), [$asset]));
                        break;
                    default:
                }
            }
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Transaction added successfully';
            unset($_SESSION['post']);
            Settings::get('hooks')['transact']($transactions);
        } catch (\Exception $e) {
            $_SESSION['js'] = 'ISLE.form(`transaction&type=' . $_POST['type'] . '`);';
            $_SESSION['post'] = $_POST;
            $_SESSION['post']['error'] = $e->getMessage();
        }
    }
    ViewUtility::return();
}

require __DIR__ . '/includes/views/header.php';
require __DIR__ . '/includes/views/transactions.php';
require __DIR__ . '/includes/views/footer.php';
