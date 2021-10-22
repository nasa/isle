<div class="d-flex">
  <div class="d-table flex-grow-1">
    <div class="d-flex">
<?php
if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
    echo '
    <a href="#" data-form="attributeForm" class="btn btn-primary me-3">
      <i class="bi-plus-lg me-1"></i>
      Add Attribute
    </a>';
}
$query_params = ISLE\ViewUtility::queryParams();
$filter['clause'] = ' WHERE 1';
$filter['params'] = [];
if (isset($query_params['q'])) {
    $filter['clause'] .= ' AND (`name` LIKE ? OR `name` LIKE ?)';
    $filter['params'][] = ['value' => $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
}
$count = ISLE\Service::executeStatement(
    '
  SELECT COUNT(*)
  FROM `' . ISLE\Settings::get('table_prefix') . 'attributes`
  ' . $filter['clause'] . '
    ',
    $filter['params']
)->fetchColumn();
ISLE\ViewUtility::resultsHeader($count);
?>
    </div>
<?php
$sort_fields = ['name' => ['direction' => 'ASC', 'type' => 'alpha']];
if ($count) {
    echo '
    <div class="table-responsive">
      <table data-node="attribute" class="table table-striped table-hover align-middle">
        <thead>
          <tr>
            <th scope="col"></th>
            <th scope="col">Name' . ISLE\ViewUtility::sortLink('name', $sort_fields) . '</th>
            <th scope="col"></th>
          </tr>
        </thead>
        <tbody>';
    $nodes = ISLE\Service::executeStatement(
        '
  SELECT *
  FROM `' . ISLE\Settings::get('table_prefix') . 'attributes`
  ' . $filter['clause'] . '
  ' . ISLE\ViewUtility::sortClause($sort_fields) . '
  ' . ISLE\ViewUtility::limitClause($count) . '
        ',
        $filter['params']
    );
    while ($row = $nodes->fetch()) {
        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';
        if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }
        echo '</td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>
              <a class="btn btn-sm btn-info" href="' . ISLE\ViewUtility::buildUrl('assets') . '?attributes[' . $row['id'] . ']=" title="Find Assets">
                <i class="bi-search"></i>
              </a>
            </td>
          </tr>';
    }
    echo '
        </tbody>
      </table>
    </div>';
} else {
    echo '
    <div class="mt-3">';
    ISLE\ViewUtility::alert([
        'type' => 'info',
        'text' => 'No' . (count($filter['params']) ? ' matching' : '') . ' attributes found.'
    ]);
    echo '
    </div>';
}

?>
  </div>
</div>
