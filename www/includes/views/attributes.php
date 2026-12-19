<?php

namespace NASA\ISLE;

?>
<div class="d-flex gap-3">
  <div class="d-table flex-grow-1">
   <form method="get" id="filters">
    <div class="d-flex gap-3">
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo '
    <a href="#" data-form="attribute" class="btn btn-primary">
      <i class="bi-plus-lg me-1"></i>
      Add Attribute
    </a>';
}

Select::from('`' . Settings::get('table_prefix') . 'attributes`');

if (QueryString::get('q')) {
    Select::andWhere(
        '`name` LIKE ? OR `name` LIKE ?',
        [
            ['value' => $query_params['q'] . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR]
        ]
    );
}

require __DIR__ . '/filters/search.php';

?>
    </div>
<?php

if (Select::count()) {

    $sort_fields = ['name' => 'ASC'];

    echo ViewUtility::pagination(Select::count());

    echo '
    <div class="table-responsive">
      <table data-node="attribute" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></th>
            <th scope="col">Name' . ViewUtility::sortLink('name', $sort_fields) . '</th>
            <th scope="col"></th>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $nodes = Select::select('*');

    while ($row = $nodes->fetch()) {

        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';

        if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }

        echo '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>
              <a class="btn btn-sm btn-info" href="' . ViewUtility::buildUrl('assets') . '?attributes[' . $row['id'] . ']=" title="Find Assets">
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
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' attributes found.') . '
    </div>';

}

?>
  </div>
</div>
