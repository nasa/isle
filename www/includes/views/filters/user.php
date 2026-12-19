<?php

namespace NASA\ISLE;

$user = QueryString::get('user');

if (is_null($user)) {
    $user_name = null;
} else {
    $user_name = Service::execute('
  SELECT CONCAT(`name`, " <", `email`, ">")
  FROM `'. Settings::get('table_prefix') . 'users`
  WHERE `id` = ?',
        [['value' => $user, 'type' => \PDO::PARAM_INT]]
    )->fetchColumn();
}

?>
<div class="input-group">
  <input type="text" class="form-control singular" data-autocomplete="users" data-target="user" placeholder="Filter by user" value="<?= htmlspecialchars($user_name ?? ''); ?>"<?= is_null($user_name) ? '' : ' readonly' ?>>
  <?= is_null($user_name) ? '' : '<div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>' ?>
  <input type="hidden" id="user" name="user" value="<?= htmlspecialchars($user ?? '') ?>">
  <div class="input-group-text"><i class="bi-person-circle"></i></div>
</div>
