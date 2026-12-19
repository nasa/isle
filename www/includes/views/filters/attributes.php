<?php

namespace NASA\ISLE;

$attributes = QueryString::get('attributes');
$ids = array_keys($attributes ?? []);
if (count($ids)) {

    $stmt = Service::execute('
  SELECT *
  FROM `' . Settings::get('table_prefix') . 'attributes`
  WHERE `id` IN (' . implode(',', array_fill(0, count($ids), '?')). ')',
        array_map(function($id) { return ['value' => intval($id), 'type' => \PDO::PARAM_INT]; }, $ids)
    );

    while ($attribute = $stmt->fetch()) {

        echo '
      <div class="col-auto">
        <input type="hidden" name="attributes[' . $attribute['id'] . ']">
        <label for="attribute-' . $attribute['id'] . '" class="fw-bold">' . $attribute['name'] . '</label><a href="#" class="float-end link-secondary" data-role="remove" data-target=".col-auto"><i class="bi-x"></i></a>
        <select id="attribute-' . $attribute['id'] . '" name="attributes[' . $attribute['id'] . '][]" class="form-select" multiple>';

        $values = Service::execute('
  SELECT NULL AS `value`
  UNION
  SELECT DISTINCT `value`
  FROM `' . Settings::get('table_prefix') . 'model_attributes` AS `model_attributes`
  WHERE `attribute` = ?
  UNION DISTINCT
  SELECT DISTINCT `value`
  FROM `' . Settings::get('table_prefix') . 'asset_attributes` AS `asset_attributes`
  WHERE `attribute` = ?
  ORDER BY `value`',
            [
                ['value' => $attribute['id'], 'type' => \PDO::PARAM_INT],
                ['value' => $attribute['id'], 'type' => \PDO::PARAM_INT]
            ]
        );

        $any_selected = false;
        $selected_values = $attributes[$attribute['id']] ?? [];
        $selected_values = is_array($selected_values) ? $selected_values : [];

        while (($value = $values->fetchColumn()) !== false) {
            $selected = in_array($value, $selected_values) ? ' selected' : '';
            $any_selected = $any_selected || $selected;
            if (is_null($value)) {
                echo '
          <option class="fst-italic" value=""' . $selected . '>' . ViewUtility::NULL_LABEL . '</option>';
            } else {
                echo '
          <option' . $selected . '>' . htmlspecialchars($value) . '</option>';
            }
        }

        echo '
        </select>
        <a href="#" data-role="clear" class="link-secondary' . ($any_selected ? '' : ' d-none') . '">Clear</a>
     </div>';
    }
}
?>
