<?php

namespace NASA\ISLE;

if (isset($_GET['logout'])) {
    $_SESSION = ['state' => 'logout'];
    header('Location: ' . Settings::get('web_root') . '/');
    exit;
}

if ($_POST) {
    if (($_POST['csrf_token'] ?? null) != $_SESSION['csrf_token']) {
        throw new \Exception('Possible CSRF attack, execution halted.');
    }
}

// Authenticate user
if (Service::getUser()->role == DataModels\Role::DOES_NOT_EXIST) {
    $is_js = false;
    foreach (headers_list() as $header) {
        $is_js = $is_js || preg_match('/javascript/', $header);
        if ($is_js) {
            throw new \Exception('Session expired. Please refresh the page.', 401);
        }
    }
    if (!isset($_GET['login']) && (($_SESSION['state'] ?? null) != 'logout')) {
        $_SESSION['message']['type'] = 'warning';
        $_SESSION['message']['text'] = 'Session expired.';
    }
    try {
        Service::authenticate();
        unset($_SESSION['state']);
    } catch (\Exception $e) {
        $_SESSION['message']['type'] = 'danger';
        $_SESSION['message']['text'] = $e->getMessage();
        header('Location: ' . $_SERVER['REQUEST_URI']); // Clear POST data
        exit;
    }
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?') . '?' . QueryString::get()->remove(['login'])->build()); // Clear POST data
    exit;
}

// Admin overrides
if (isset($_GET['admin']) && Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {

    if (isset($_GET['admin']['uninstall'])) {
        if (isset($_GET['admin']['confirm'])) {
            Service::uninstall();
            header('Location: ' . Settings::get('web_root') . '/');
        } else {
            require_once 'includes/views/layouts/pagestart.php';
            echo '
<div class="alert alert-danger">Uninstalling will remove all data and settings. It is recommended to backup settings.php before uninstalling.</div>
<a href="?admin[uninstall]=1&admin[confirm]=1" class="btn btn-danger">Uninstall</a>
<a href="?" class="btn btn-secondary">Nevermind</a>';
            require_once 'includes/views/layouts/pageend.php';
        }
        exit;
    }

    if (isset($_GET['admin']['user']) && is_numeric($_GET['admin']['user'])) {
        Service::setUser(Service::getUser($_GET['admin']['user']));
    }

    if (isset($_GET['admin']['role']) && is_numeric($_GET['admin']['role'])) {
        $user = Service::getUser();
        $user->id = DataModels\Role::from(intval($_GET['admin']['role']));
        Service::setUser($user);
    }
}

// Validate role
if (Service::getUser()->role == DataModels\Role::DOES_NOT_EXIST) {
    throw new \Exception('User does not exist!');
}
if (Service::getUser()->role == DataModels\Role::DISABLED) {
    throw new \Exception('User is disabled!');
}
