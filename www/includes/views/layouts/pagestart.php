<!doctype html>
<html lang="en" class="h-100">
  <head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="<?= ISLE\Settings::get('web_root'); ?>/isle.svg" type="image/svg+xml">
    <?= ISLE\Settings::get('bs_css') ?>
    <?= ISLE\Settings::get('bs_icons') ?>
    <link href="<?= ISLE\Settings::get('web_root'); ?>/styles/main.css" rel="stylesheet">
    <title><?= ISLE\Settings::get('title') ?: 'ISLE'; ?></title>
  </head>
<?php
flush(); /* Allows the browser to start getting content while the server is still loading the rest of the page. http://developer.yahoo.com/performance/rules.html#page-nav */
?>
  <body class="d-flex flex-column h-100 disabled">
    <header>
      <nav class="navbar navbar-expand-lg navbar-dark fixed-top bg-dark">
        <div class="container-fluid">
          <a class="navbar-brand d-flex" href="<?= ISLE\Settings::get('web_root'); ?>/">
            <?= ISLE\Settings::get('logo') ? '<img class="me-2" src=" ' . ISLE\Settings::get('logo') . '">' : '' ?>
            <?= ISLE\Settings::get('title') ? '<h3 class="mb-0 me-2">' . ISLE\Settings::get('title') . '</h3>' : '' ?>
          </a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse justify-content-center" id="mainNavbar">
            <ul class="navbar-nav mb-2 mb-lg-0">
<?php
$nav_items = [
    ['name' => 'Assets', 'path' => 'assets', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Models', 'path' => 'models', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Manufacturers', 'path' => 'manufacturers', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Locations', 'path' => 'locations', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Categories', 'path' => 'categories', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Attributes', 'path' => 'attributes', 'role' => ISLE\DataModels\Role::VIEWER],
    ['name' => 'Transactions', 'path' => 'transactions' , 'role' => ISLE\DataModels\Role::USER],
    ['name' => 'Users', 'path' => 'users', 'role' => ISLE\DataModels\Role::ADMINISTRATOR],
];
foreach ($nav_items as $nav_item) {
    if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] >= $nav_item['role']) {
        echo '
              <li class="nav-item">
                <a class="nav-link' . ($nav_item['path'] == basename($_SERVER['PHP_SELF'], '.php') ? ' active' : '') . '" href="' . ISLE\ViewUtility::buildUrl($nav_item['path']) . '">
                ' . $nav_item['name'] . '
                </a>
              </li>';
    }
}
ISLE\Settings::get('hooks')['menu']();
?>
           </ul>
          </div>
<?php
if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] >= ISLE\DataModels\Role::VIEWER) {
    echo '
          <div class="navbar-nav dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="' . $_SESSION['user']['name'] . '">
              <i class="bi-person-circle"></i>
            </a>
            <ul class="dropdown-menu" aria-labelledby="userDropDown">
              <li><a class="dropdown-item" href="?logout=1">Sign Out</a></li>
              <li><a class="dropdown-item" href="' . ISLE\ViewUtility::buildUrl('assets') . '?user=' . $_SESSION['user']['id'] . '">My Assets</a></li>
              <li><a class="dropdown-item" href="#" data-form="userForm&id=' . $_SESSION['user']['id'] . '">Edit Profile</a></li>';

    if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::ADMINISTRATOR) {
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
          <form class="d-flex" method="get">
            <input type="search" name="q" class="form-control" placeholder="Search" aria-label="Search">
          </form>';
}
if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] >= ISLE\DataModels\Role::USER) {
    echo '
          <button type="button" title="Shopping Cart" class="btn btn-secondary ms-2" ' . (count($_SESSION['cart']) ? '' : ' disabled') . ' data-cart="cart">
            <i class="bi-cart-fill"></i>
            <span class="badge bg-primary ms-2">' . ISLE\ViewUtility::format(count($_SESSION["cart"])) . '</span>
          </button>';
}
?>
        </nav>
      </header>
      <main class="container-fluid py-3">
<?php
if (isset($_SESSION['message'])) {
    ISLE\ViewUtility::alert($_SESSION['message']);
    unset($_SESSION['message']);
}
ISLE\Settings::get('hooks')['page_start']();
?>
