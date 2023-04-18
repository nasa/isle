<?php

namespace NASA\ISLE;

?>
<div class="d-flex gap-3">
  <div class="d-table flex-grow-1">
   <form method="get" id="filters">
    <div class="d-flex gap-3">
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo ViewUtility::addButton('manufacturer');
}

echo ViewUtility::hiddenInputs(['sort']);

Select::from('
  `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
  LEFT JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
    ON `manufacturers`.`id` = `models`.`manufacturer`
  LEFT JOIN `' . Settings::get('table_prefix') . 'assets` AS `assets`
    ON `models`.`id` = `assets`.`model`
');

if (QueryString::get('q')) {
    Select::andWhere(
        '`manufacturers`.`name` LIKE ? OR `manufacturers`.`name` LIKE ?',
        [
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR]
        ]
    );
}

Select::groupBy('`manufacturers`.`id`');
Select::having(QueryString::get('assets') ? 'HAVING COUNT(`assets`.`id`) > 0' : '');

require __DIR__ . '/filters/search.php';
require __DIR__ . '/filters/assets.php';
require __DIR__ . '/filters/apply.php';

?>
    </div>
   </form>
<?php

if (Select::count()) {

    $sort_fields = [
        'name' => 'ASC',
        'assets' => 'ASC'
    ];

    echo ViewUtility::pagination(Select::count());

    echo '
    <div class="table-responsive">
      <table data-node="manufacturer" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></th>
            <th scope="col">Name' . ViewUtility::sortLink('name', $sort_fields) . '</th>
            <th scope="col">Assets' . ViewUtility::sortLink('assets', $sort_fields, 'numeric') . '</th>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $manufacturers = Select::select('
  `manufacturers`.*,
  SUM(CASE WHEN `assets`.`id` IS NOT NULL THEN 1 ELSE 0 END) AS `assets`
    ');

    while ($row = $manufacturers->fetch()) {

        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';

        if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }

        echo '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>
              <a class="btn btn-sm btn-info" href="' . ViewUtility::buildUrl('assets') . '?manufacturers[]=' . $row['id'] . '" title="Find Assets">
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
    <div class="mt-3">
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' manufacturers found.') . '
    </div>';
}

?>
  </div>
</div>
