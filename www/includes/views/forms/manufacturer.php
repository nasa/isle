<?php

namespace NASA\ISLE;

if (isset($_GET['id'])) {
    $row = Service::execute('
  SELECT *
  FROM `' . Settings::get('table_prefix') . 'manufacturers`
  WHERE `id` = ?',
        [['value' => $_GET['id'], 'type' => \PDO::PARAM_INT]]
    )->fetch();
} else {
    $row = [
        'id' => $_SESSION['post']['id'] ?? '',
        'name' => $_SESSION['post']['name'] ?? ''
    ];
}
ob_start();
?>
<form method="post" action="<?= ViewUtility::buildUrl('manufacturers') ?>" autocomplete="off" class="needs-validation<?= isset($_SESSION['post']) ? ' was-validated' : '' ?>" novalidate>
  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
  <input type="hidden" name="referrer" value="<?= $_GET['referrer'] ?? '' ?>">
  <?= $row['id'] ? '<input type="hidden" name="id" value="' . $row['id'] . '">' : '' ?>
  <div class="form-floating">
    <input id="name" type="text" name="name" class="form-control" value="<?= $row['name'] ?>" required>
    <label for="name">Name</label>
    <div class="invalid-feedback">Required</div>
  </div>
<?php
if (isset($_SESSION['post']['error'])) {
    echo '
  <div class="is-invalid"></div>
  <div class="invalid-feedback">' . htmlspecialchars($_SESSION['post']['error']) . '</div>';
}
?>
</form>
<?= ViewUtility::modal((isset($_GET['id']) ? 'Edit' : 'Add') . ' Manufacturer', ob_get_clean(), isset($_GET['id'])) ?>
