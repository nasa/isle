<?php

namespace NASA\ISLE;

$show = (
    QueryString::get('manufacturers') ||
    QueryString::get('series') ||
    QueryString::get('model') ||
    QueryString::get('attributes')
) ? ' show' : '';

?>
<div class="row pt-2 collapse<?= $show ?>" id="multiple">
  <div class="col-auto">
    <label for="manufacturers[]" class="fw-bold">Manufacturer</label>
    <select class="form-select" name="manufacturers[]" multiple>
<?php

$stmt = Service::execute('SELECT * FROM `' . Settings::get('table_prefix') . 'manufacturers` ORDER BY `name`');
$was_selected = is_array(QueryString::get('manufacturers')) ? QueryString::get('manufacturers') : [];
$any_selected = false;

foreach ($stmt as $manufacturer) {
    $selected = in_array($manufacturer['id'], $was_selected) ? ' selected' : '';
    $any_selected = $any_selected || $selected;
    echo '
      <option value="' . $manufacturer['id'] . '"' . $selected . '>' . $manufacturer['name'] . '</option>';
}

?>
    </select>
    <a href="#" data-role="clear" class="link-secondary<?= $any_selected ? '' : ' d-none'; ?>">Clear</a>
  </div>
  <div class="col-auto">
    <label for="series[]" class="fw-bold">Series</label>
    <select class="form-select" name="series[]" multiple>
<?php

$stmt = Service::execute('SELECT DISTINCT `series` FROM `' . Settings::get('table_prefix') . 'models` ORDER BY `series`');
$was_selected = is_array(QueryString::get('series')) ? QueryString::get('series') : [];
$any_selected = false;

while (($series = $stmt->fetchColumn()) !== false) {

    $selected = in_array($series, $was_selected) ? ' selected' : '';
    $any_selected = $any_selected || $selected;

    if (is_null($series)) {
        echo '
      <option class="fst-italic" value=""' . $selected . '>' . ViewUtility::NULL_LABEL . '</option>';
    } else {
        echo '
      <option' . $selected . '>' . $series . '</option>';
    }
}

?>
    </select>
    <a href="#" data-role="clear" class="link-secondary<?= $any_selected ? '' : ' d-none'; ?>">Clear</a>
  </div>
  <div class="col-auto">
    <label for="models[]" class="fw-bold">Model</label>
    <select class="form-select" name="models[]" multiple>
<?php

$stmt = Service::execute('SELECT DISTINCT `model` FROM `' . Settings::get('table_prefix') . 'models` ORDER BY `model`');
$was_selected = is_array(QueryString::get('models')) ? QueryString::get('models') : [];
$any_selected = false;

while (($model = $stmt->fetchColumn()) !== false) {

    $selected = in_array($model, $was_selected) ? ' selected' : '';
    $any_selected = $any_selected || $selected;

    echo '
      <option' . $selected . '>' . $model . '</option>';
}

?>
    </select>
    <a href="#" data-role="clear" class="link-secondary<?= $any_selected ? '' : ' d-none'; ?>">Clear</a>
  </div>
<?php

require_once __DIR__ . '/attributes.php';

?>
  <div class="col-auto mt-4">
    <input type="text" class="form-control" data-autocomplete="attributes" data-target="attribute" placeholder="Add Attribute...">
    <input type="hidden" id="attribute">
  </div>
</div>

