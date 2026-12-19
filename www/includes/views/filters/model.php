<?php

namespace NASA\ISLE;

$model = QueryString::get('model');

if (is_null($model)) {
    $model_name = null;
} else {
    $model_name = Service::execute('
SELECT CONCAT_WS(" ", `manufacturers`.`name`, `models`.`model`, `models`.`description`)
FROM
  `' . Settings::get('table_prefix') . 'models` AS `models`
  JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
WHERE `models`.`id` = ?
        ',
        [['value' => $model, 'type' => \PDO::PARAM_INT]]
    )->fetchColumn();
}

?>
<div class="input-group">
  <input type="text" class="form-control singular" data-autocomplete="models" data-target="model" placeholder="Filter by model" value="<?= htmlspecialchars($model_name ?? ''); ?>"<?= ($model_name ?? false) ? ' readonly' : '' ?>>
  <?= ($model_name ?? false) ? '<div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>' : '' ?>
  <input type="hidden" id="model" name="model" value="<?= htmlspecialchars($model ?? ''); ?>">
  <div class="input-group-text"><i class="bi-box"></i></div>
</div>
