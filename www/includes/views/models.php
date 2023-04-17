<?php

namespace NASA\ISLE;

?>
<div class="d-flex gap-3">
  <aside class="sidebar">
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo ViewUtility::addButton('model');
} else {
    echo '
    <div class="btn">&nbsp;</div>';
}

echo ViewUtility::collapsibleTree('categories');

?>
  </aside>
  <div class="d-table flex-grow-1">
   <form method="get" id="filters">
    <div class="d-flex gap-3">
<?php

echo ViewUtility::hiddenInputs(['sort', 'categories']);

Select::from('
  `' . Settings::get('table_prefix') . 'models` AS `models`
  LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'assets` AS `assets`
    ON `models`.`id` = `assets`.`model`
');

if (QueryString::get('categories')) {
    Select::andWhere('
  `models`.`id` IN (
    SELECT `model`
    FROM `' . Settings::get('table_prefix') . 'model_categories`
    WHERE `category` IN (
      SELECT `categories`.`id`
      FROM
        `' . Settings::get('table_prefix') . 'categories` AS `categories`,
      `' . Settings::get('table_prefix') . 'categories` AS `ancestors`
      WHERE
        `categories`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
        AND `ancestors`.`id` = ?
    )
  )
    ', [['value' => QueryString::get('categories'), 'type' => \PDO::PARAM_INT]]
    );
}

if (QueryString::get('q')) {
    Select::andWhere('
  `manufacturers`.`name` LIKE ?
  OR `manufacturers`.`name` LIKE ?
  OR `models`.`model` LIKE ?
  OR `models`.`model` LIKE ?
  OR `models`.`series` LIKE ?
  OR `models`.`series` LIKE ?
  OR `models`.`description` LIKE ?
  OR `models`.`description` LIKE ?
  OR `models`.`id` IN (
    SELECT DISTINCT `model`
    FROM `' . Settings::get('table_prefix') . 'model_attributes`
    WHERE `value` LIKE ?
  )
        ',
        [
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q'), 'type' => \PDO::PARAM_STR]
        ]
    );
}

if (is_array(QueryString::get('manufacturers'))) {
    Select::andWhere('
  `manufacturers`.`id` IN (
     ' . implode(',', array_fill(0, count(QueryString::get('manufacturers')), '?')) . '
  )
        ',
        array_map(
            function($manufacturer) {
                return ['value' => $manufacturer, 'type' => \PDO::PARAM_INT];
            },
            QueryString::get('manufacturers')
        )
    );
}

if (is_array(QueryString::get('models'))) {
    Select::andWhere(
        '`models`.`model` IN (' . implode(',', array_fill(0, count(QueryString::get('models')), '?')) . ')',
        array_map(
            function($model) {
                return ['value' => $model, 'type' => \PDO::PARAM_INT];
            },
            QueryString::get('models')
        )
    );
}

if (is_array(QueryString::get('series'))) {
    Select::andWhere('
  COALESCE(`models`.`series`, "") IN (
    ' . implode(',', array_fill(0, count(QueryString::get('series')), '?')) . '
  )
        ',
        array_map(
            function($series) {
                return ['value' => $series, 'type' => \PDO::PARAM_STR];
            },
            QueryString::get('series')
        )
    );
}

if (is_array(QueryString::get('attributes'))) {
    $ors = [];
    $binds = [];
    foreach (QueryString::get('attributes') as $attribute => $values) {
        if (!is_array($values)) {
            $ors[] = '
    (
      `models`.`id` IN (
        SELECT `model`
        FROM `' . Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ?
    )';
            $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            continue;
        }
        if (in_array('', $values)) {
            $values = array_diff($values, ['']);
            $ors[] = '
    (
      `models`.`id` NOT IN (
        SELECT `model`
        FROM `' . Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ?
      )
    )';
            $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            if (count($values) == 0) {
                continue;
            }
        }
        $ors[] = '
    (
      `models`.`id` IN (
        SELECT `model`
        FROM `' . Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ? AND `value` IN (' . implode(',', array_fill(0, count($values), '?')) . ')
      )
    )';
        $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
        foreach ($values as $value) {
            $binds[] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }
    }
    Select::andWhere(implode(' OR ', $ors), $binds);
}

Select::groupBy('`models`.`id`');
Select::having(QueryString::get('assets') ? 'COUNT(`assets`.`id`) > 0' : '');

require __DIR__ . '/filters/search.php';
require __DIR__ . '/filters/assets.php';
require __DIR__ . '/filters/more.php';
require __DIR__ . '/filters/apply.php';

?>
    </div>
<?php

require_once __DIR__ . '/filters/multiple.php';

?>
   </form>
<?php
if (Select::count()) {

    echo ViewUtility::pagination(Select::count());

    $sort_fields = [
        'manufacturer_name' => 'ASC',
        'model' => 'ASC',
        'series' => 'ASC',
        'description' => 'ASC',
        'assets' => 'ASC'
    ];

    echo '
    <div class="table-responsive">
      <table data-node="model" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th role="col"></th>
            <th role="col"></th>
            <th role="col">Manufacturer' . ViewUtility::sortLink('manufacturer_name', $sort_fields, 'alpha'). '</th>
            <th role="col">Series' . ViewUtility::sortLink('series', $sort_fields, 'alpha'). '</th>
            <th role="col">Model' . ViewUtility::sortLink('model', $sort_fields, 'alpha'). '</th>
            <th role="col">Description' . ViewUtility::sortLink('description', $sort_fields, 'alpha'). '</th>
            <th role="col">URL</th>
            <th role="col">Assets' . ViewUtility::sortLink('assets', $sort_fields, 'numeric'). '</th>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $stmt = Select::select('
  `models`.*,
  `manufacturers`.`name` AS `manufacturer_name`,
  COUNT(`assets`.`id`) AS `assets`
    ');
    while ($row = $stmt->fetch()) {

        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';

        if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }

        echo '<td>';

        if ($row['image']) {
            $web_path = Settings::get('web_root') . '/uploads/images/thumbs/' . substr($row['image'], 0, 2) . '/' . $row['image'] . '.jpg';
            if ($row['image']) {
                echo '<img src="' . $web_path . '">';
            }
        }

        echo '  </td>
            <td>' . htmlspecialchars($row['manufacturer_name']) . '</td>
            <td>' . htmlspecialchars($row['series']) . '</td>
            <td>' . htmlspecialchars($row['model']) . '</td>
            <td>' . htmlspecialchars($row['description']) . '</td>
            <td>' . ($row['url'] ? '<a href="' . $row['url'] . '" target="_blank" class="btn btn-link" title="Open external URL"><i class="bi-globe2"></i></a>' : '') . '</td>
            <td>
              <a href="' . ViewUtility::buildUrl('assets') . '?model=' . $row['id'] . '" class="btn btn-sm btn-info">
                <span class="badge bg-secondary me-1">' . ViewUtility::numberFormat($row['assets']) . '</span>
                <i class="bi-search"></i>
              </a>
            </td>
          </tr>';
    }

    echo '
        </tbody>
      </table>
    </div>';

    echo ViewUtility::pagination(Select::count());

} else {

   echo '
    <div class="mt-2">
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' models found.') . '
    </div>';
}

?>
  </div>
</div>
