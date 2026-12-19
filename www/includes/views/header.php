<?php

namespace NASA\ISLE;

?><!doctype html>
<html lang="en" class="h-100">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= Settings::get('web_root'); ?>/isle.svg" type="image/svg+xml">
    <?= Settings::get('bs_css') ?>
    <?= Settings::get('bs_icons') ?>
    <link href="<?= Settings::get('web_root'); ?>/styles/main.css" rel="stylesheet">
    <title><?= Settings::get('title') ?: 'ISLE'; ?></title>
  </head>
<?php

flush(); /* Allows the browser to start getting content while the server is still loading the rest of the page. http://developer.yahoo.com/performance/rules.html#page-nav */

$_SESSION['csrf_token'] = base64_encode(hash('sha256', session_id()));

?>
  <body class="d-flex flex-column h-100 gap-3 disabled">
    <header>
      <nav class="navbar navbar-expand-lg navbar-dark fixed-top bg-dark" data-bs-theme="dark">
        <div class="container-fluid">
          <a class="navbar-brand d-flex" href="<?= Settings::get('web_root'); ?>/">
            <?= Settings::get('brand') ?>
          </a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse justify-content-center" id="mainNavbar">
            <ul class="navbar-nav mb-2 mb-lg-0">
<?php

$nav_items = [
    ['name' => 'Assets', 'path' => 'assets', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Models', 'path' => 'models', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Manufacturers', 'path' => 'manufacturers', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Locations', 'path' => 'locations', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Categories', 'path' => 'categories', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Attributes', 'path' => 'attributes', 'role' => DataModels\Role::VIEWER],
    ['name' => 'Transactions', 'path' => 'transactions' , 'role' => DataModels\Role::USER],
    ['name' => 'Users', 'path' => 'users', 'role' => DataModels\Role::ADMINISTRATOR],
];

foreach ($nav_items as $nav_item) {
    if (Service::getUser()->hasRole($nav_item['role'])) {
        echo '
              <li class="nav-item">
                <a class="nav-link' . ($nav_item['path'] == basename($_SERVER['PHP_SELF'], '.php') ? ' active' : '') . '" href="' . ViewUtility::buildUrl($nav_item['path']) . '">
                ' . $nav_item['name'] . '
                </a>
              </li>';
    }
}

Settings::get('hooks')['menu']();

?>
           </ul>
          </div>
<?php

if (Service::getUser()->hasRole(DataModels\Role::DISABLED)) {
    echo '
          <div class="navbar-nav dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="' . Service::getUser()->name . '">
              <i class="bi-person-circle"></i>
            </a>
            <ul class="dropdown-menu" aria-labelledby="userDropDown">
              <li><a class="dropdown-item" href="?logout=1">Sign Out</a></li>
              <li><a class="dropdown-item" href="' . ViewUtility::buildUrl('assets') . '?user=' . Service::getUser()->id . '">My Assets</a></li>
              <li><a class="dropdown-item" href="#" data-form="user&id=' . Service::getUser()->id . '">Edit Profile</a></li>';

    if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
        echo '
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="#" data-import="sql">Import SQL</a></li>
              <li><a class="dropdown-item" href="#" data-export="sql">Export SQL</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="#" data-import="uploads">Import Uploads</a></li>
              <li><a class="dropdown-item" href="#" data-export="uploads">Export Uploads</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item text-danger" href="?admin[uninstall]=1">Uninstall</a></li>';
    }

    echo '
            </ul>
          </div>
          <form method="get" action="assets' . (Settings::get('short_urls') ? '' : '.php') . '">
            <input type="search" name="q" class="form-control" placeholder="Search assets" aria-label="Search assets">
          </form>';
}

if (Service::getUser()->hasRole(DataModels\Role::USER)) {
    echo '
          <button type="button" title="Shopping Cart" class="btn btn-secondary ms-2" ' . (count(Service::getUserData('cart')) ? '' : ' disabled') . ' data-cart="cart">
            <i class="bi-cart-fill"></i>
            <span class="badge bg-primary ms-2">' . ViewUtility::numberFormat(count(Service::getUserData('cart'))) . '</span>
          </button>';
}

?>
        </nav>
      </header>
      <main class="container-fluid">
<?php


if (isset($_SESSION['message'])) {
    echo ViewUtility::alert($_SESSION['message']['type'], $_SESSION['message']['text']);
    unset($_SESSION['message']);
}

Settings::get('hooks')['page_start']();

?>
