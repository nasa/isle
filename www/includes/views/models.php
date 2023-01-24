<div class="d-flex">
  <aside class="sidebar pe-3">
<?php
if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
    echo '
    <a href="#" class="btn btn-primary" data-form="modelForm">
      <i class="bi-plus-lg me-1"></i>
      Add Model
    </a>';
} else {
    echo '
    <div class="btn pe-none">&nbsp;</div>';
}
ISLE\ViewUtility::collapsibleTree('categories');
?>
  </aside>
  <div class="d-table flex-grow-1">
    <div class="d-flex">
<?php
$filter['clause'] = ' WHERE 1';
$filter['params'] = [];
$query_params = ISLE\ViewUtility::queryParams();
if (isset($query_params['categories'])) {
    $filter['clause'] .= ' AND `models`.`id` IN (
  SELECT `model`
  FROM `' . ISLE\Settings::get('table_prefix') . 'model_categories`
  WHERE `category` IN (
    SELECT `categories`.`id`
    FROM
      `' . ISLE\Settings::get('table_prefix') . 'categories` AS `categories`,
      `' . ISLE\Settings::get('table_prefix') . 'categories` AS `ancestors`
    WHERE
      `categories`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
      AND `ancestors`.`id` = ?
  )
)';
    $filter['params'][] = ['value' => $query_params['categories'], 'type' => \PDO::PARAM_INT];
}
$count = ISLE\Service::executeStatement(
    '
  SELECT COUNT(*)
  FROM `' . ISLE\Settings::get('table_prefix') . 'models` AS `models`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'assets` AS `assets`
    ON `models`.`id` = `assets`.`model`
  ' . $filter['clause'] . '
    ',
    $filter['params']
)->fetchColumn();
ISLE\ViewUtility::resultsHeader($count);
?>
    </div>
<?php
$sort_fields = [
    'manufacturer' => ['direction' => 'ASC', 'type' => 'alpha'],
    'model' => ['direction' => 'ASC', 'type' => 'alpha'],
    'series' => ['direction' => 'ASC', 'type' => 'alpha'],
    'description' => ['direction' => 'ASC', 'type' => 'alpha'],
    'assets' => ['direction' => 'ASC', 'type' => 'numeric']
];
if ($count) {
    echo '
    <div class="table-responsive">
      <table data-node="model" class="table table-striped table-hover align-middle">
        <thead>
          <tr>
            <th role="col"></th>
            <th role="col"></th>
            <th role="col">Manufacturer' . ISLE\ViewUtility::sortLink('manufacturer', $sort_fields). '</th>
            <th role="col">Series' . ISLE\ViewUtility::sortLink('series', $sort_fields). '</th>
            <th role="col">Model' . ISLE\ViewUtility::sortLink('model', $sort_fields). '</th>
            <th role="col">Description' . ISLE\ViewUtility::sortLink('description', $sort_fields). '</th>
            <th role="col">URL</th>
            <th role="col">Assets' . ISLE\ViewUtility::sortLink('assets', $sort_fields). '</th>
          </tr>
        </thead>
        <tbody>';
    $stmt = ISLE\Service::executeStatement(
        '
  SELECT
    `models`.*,
    `manufacturers`.`name` AS `manufacturer_name`,
    COUNT(`assets`.`id`) AS `assets`
  FROM `' . ISLE\Settings::get('table_prefix') . 'models` AS `models`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'assets` AS `assets`
    ON `models`.`id` = `assets`.`model`
  ' . $filter['clause'] . '
  GROUP BY `models`.`id`
  ' . ISLE\ViewUtility::sortClause($sort_fields) . '
  ' . ISLE\ViewUtility::limitClause($count) . '
        ',
        $filter['params']);
    while ($row = $stmt->fetch()) {
        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';
        if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }
        echo '<td>';
        if ($row['image']) {
            $web_path = ISLE\Settings::get('web_root') . '/uploads/images/thumbs/' . substr($row['image'], 0, 2) . '/' . $row['image'] . '.jpg';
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
              <a href="' . ISLE\ViewUtility::buildUrl('assets') . '?model=' . $row['id'] . '" class="btn btn-sm btn-info">
                <span class="badge bg-secondary me-1">' . ISLE\ViewUtility::format($row['assets']) . '</span>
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
        'text' => 'No' . (count($filter['params']) ? ' matching' : '') . ' models found.'
    ]);
    echo '
    </div>';
}
?>
  </div>
</div>
