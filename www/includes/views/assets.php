<div class="d-flex">
  <aside class="sidebar pe-3">
<?php
if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
    echo '
    <a href="#" class="btn btn-primary" data-form="assetForm">
      <i class="bi-plus-lg me-1"></i> Add Asset
    </a>';
} else {
    echo '<div class="btn pe-none">&nbsp;</div>';
}
$query_params = ISLE\ViewUtility::queryParams();
?>
    <ul class="btn-toggle-nav list-unstyled my-2">
      <li>
        <button class="btn btn-toggle align-items-center rounded" data-bs-toggle="collapse" data-bs-target="#roles" aria-expanded="<?= isset($query_params['state']) ? 'true' : 'false'; ?>"></button>
        <a href="?<?= ISLE\ViewUtility::buildQuery([], ['status', 'page']); ?>" class="link-dark fw-bold">Status</a>
        <div class="roles ms-3 collapse<?= isset($query_params['state']) ? ' show' : ''; ?>" id="roles">
          <ul class="btn-toggle-nav list-unstyled">
<?php
$statuses = [
    'Available',
    'Checked Out',
    'Restricted'
];
foreach ($statuses as $status) {
    $bold = (($query_params['status'] ?? null) == $status) ? ' fw-bold' : '';
    echo '
            <li>
              <button class="btn btn-toggle invisible"></button>
              <a href="?' . ISLE\ViewUtility::buildQuery(['status' => $status], ['status']) . '" class="link-dark' . $bold . '">
                ' . $status . '
              </a>
            </li>';
}
?>
          </ul>
        </div>
      </li>
    </ul>
<?php
ISLE\ViewUtility::collapsibleTree('categories');
ISLE\ViewUtility::collapsibleTree('locations');
?>
  </aside>
  <div class="d-table flex-grow-1">
   <form method="get">
    <div class="d-flex">
<?php
$filter = ['clause' => 'WHERE 1', 'params' => []];
if (isset($query_params['status'])) {
    switch ($query_params['status']) {
        case 'Checked Out':
            $types = ISLE\DataModels\TransactionType::CHECK_OUT;
            break;
        case 'Restricted':
            $types = ISLE\DataModels\TransactionType::RESTRICT;
            break;
        default:
            $types = implode(',', [
                'NULL',
                ISLE\DataModels\TransactionType::CHECK_IN,
                ISLE\DataModels\TransactionType::UNRESTRICT
            ]);
    }
    $filter['clause'] .= ' AND `transactions`.`type` IN (' . $types . ')';
}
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
if (isset($query_params['locations'])) {
    $filter['clause'] .= ' AND `locations`.`id` IN (
  SELECT `locations`.`id`
  FROM
    `' . ISLE\Settings::get('table_prefix') . 'locations` AS `locations`,
    `' . ISLE\Settings::get('table_prefix') . 'locations` AS `ancestors`
  WHERE
    `locations`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
    AND `ancestors`.`id` = ?
)';
    $filter['params'][] = ['value'=> $query_params['locations'], 'type' => \PDO::PARAM_INT];
}
if (isset($query_params['q'])) {
    $filter['clause'] .= '
  AND (
    `manufacturers`.`name` LIKE ?
    OR `manufacturers`.`name` LIKE ?
    OR `models`.`model` LIKE ?
    OR `models`.`model` LIKE ?
    OR `models`.`series` LIKE ?
    OR `models`.`series` LIKE ?
    OR `models`.`description` LIKE ?
    OR `models`.`description` LIKE ?
    OR `assets`.`serial` LIKE ?
    OR `assets`.`serial` LIKE ?
    OR `assets`.`id` IN (
      SELECT DISTINCT `asset`
      FROM `' . ISLE\Settings::get('table_prefix') . 'asset_attributes`
      WHERE `value` LIKE ?
    )
    OR `models`.`id` IN (
      SELECT DISTINCT `model`
      FROM `' . ISLE\Settings::get('table_prefix') . 'model_attributes`
      WHERE `value` LIKE ?
    )
  )
    ';
    $filter['params'][] = ['value' =>  $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' =>  $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' =>  $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' =>  $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' =>  $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => '% ' . $query_params['q'] . '%', 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => $query_params['q'], 'type' => \PDO::PARAM_STR];
    $filter['params'][] = ['value' => $query_params['q'], 'type' => \PDO::PARAM_STR];
}
if (isset($query_params['overdue'])) {
    $filter['clause'] .= ' AND `transactions`.`type` = ? AND `transactions`.`returning` < CURDATE()';
    $filter['params'][] = ['value' => ISLE\DataModels\TransactionType::CHECK_OUT, 'type' => \PDO::PARAM_INT];
}
if (isset($query_params['user'])) {
    if ($query_params['user'] != $_SESSION['user']['id'] && $_SESSION['user']['role'] < ISLE\DataModels\Role::ADMINISTRATOR) {
        throw new Exception('You are unauthorized to filter by other users.');
    }
    $filter['clause'] .= ' AND `users`.`id` = ? AND `transactions`.`type` = 1';
    $filter['params'][] = ['value' => $query_params['user'], 'type' => \PDO::PARAM_INT];
}
if (isset($query_params['manufacturers']) && is_array($query_params['manufacturers'])) {
    $filter['clause'] .= ' AND `manufacturers`.`id` IN (' . implode(',', array_fill(0, count($query_params['manufacturers']), '?')) . ')';
    foreach ($query_params['manufacturers'] as $manufacturer) {
        $filter['params'][] = ['value' => $manufacturer, 'type' => \PDO::PARAM_INT];
    }
}
if (isset($query_params['model'])) {
    $filter['clause'] .= ' AND `models`.`id` = ?';
    $filter['params'][] = ['value' => $query_params['model'], 'type' => \PDO::PARAM_INT];
}
if (isset($query_params['models']) && is_array($query_params['models'])) {
    $filter['clause'] .= ' AND `models`.`model` IN (' . implode(',', array_fill(0, count($query_params['models']), '?')) . ')';
    foreach ($query_params['models'] as $model) {
        $filter['params'][] = ['value' => $model, 'type' => \PDO::PARAM_INT];
    }
}
if (isset($query_params['series']) && is_array($query_params['series'])) {
    $filter['clause'] .= ' AND COALESCE(`models`.`series`, "") IN (' . implode(',', array_fill(0, count($query_params['series']), '?')) . ')';
    foreach ($query_params['series'] as $series) {
        $filter['params'][] = ['value' => $series, 'type' => \PDO::PARAM_STR];
    }
}
if (isset($query_params['attributes']) && is_array($query_params['attributes'])) {
    $filter['clause'] .= '
  AND (
    ';
    foreach ($query_params['attributes'] as $attribute => $values) {
        if (!is_array($values)) {
            $attributes_filter[] = '
    (
      `models`.`id` IN (
        SELECT `model`
        FROM `' . ISLE\Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ?
      ) OR `assets`.`id` IN (
        SELECT `asset`
        FROM `' . ISLE\Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ?
      )
    )
            ';
            $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            continue;
        }
        if (in_array('', $values)) {
            $values = array_diff($values, ['']);
            $attributes_filter[] = '
    (
      `models`.`id` NOT IN (
        SELECT `model`
        FROM `' . ISLE\Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ?
      ) AND `assets`.`id` NOT IN (
        SELECT `asset`
        FROM `' . ISLE\Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ?
      )
    )
            ';
            $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            if (count($values) == 0) {
                continue;
            }
        }
        $attributes_filter[] = '
    (
      `models`.`id` IN (
        SELECT `model`
        FROM `' . ISLE\Settings::get('table_prefix') . 'model_attributes`
        WHERE `attribute` = ? AND `value` IN (' . implode(',', array_fill(0, count($values), '?')) . ')
      ) OR `assets`.`id` IN (
        SELECT `asset`
        FROM `' . ISLE\Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ? AND `value` IN (' . implode(',', array_fill(0, count($values), '?')) . ')
      )
    )
        ';
        $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
        foreach ($values as $value) {
            $filter['params'][] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }
        $filter['params'][] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
        foreach ($values as $value) {
            $filter['params'][] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }
    }
    $filter['clause'] .= '
    ' . implode(' OR ', $attributes_filter) . '
  )
    ';
}
$sort_fields = [
    'manufacturer' => ['direction' => 'ASC', 'type' => 'alpha'],
    'model' => ['direction' => 'ASC', 'type' => 'alpha'],
    'series' => ['direction' => 'ASC', 'type' => 'alpha'],
    'description' => ['direction' => 'ASC', 'type' => 'alpha'],
    'serial' => ['direction' => 'ASC', 'type' => 'alpha']
];
$count = ISLE\Service::executeStatement(
    '
  SELECT COUNT(*)
  FROM `' . ISLE\Settings::get('table_prefix') . 'assets` AS `assets`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'locations` AS `locations`
    ON `assets`.`location` = `locations`.`id`
  LEFT JOIN (SELECT `asset`, MAX(`ts`) AS `ts` FROM `' . ISLE\Settings::get('table_prefix') . 'transactions` GROUP BY `asset`) AS `last_transactions`
    ON `assets`.`id` = `last_transactions`.`asset`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'transactions` AS `transactions`
    ON `transactions`.`asset` = `last_transactions`.`asset`
    AND `transactions`.`ts` = `last_transactions`.`ts`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'users` AS `users`
    ON `transactions`.`user` = `users`.`id`
  ' . $filter['clause'] . '
    ',
    $filter['params']
)->fetchColumn();
ISLE\ViewUtility::pager($count);
ISLE\ViewUtility::hiddenQuery([], ['q', 'user', 'page', 'overdue', 'manufacturers', 'models', 'series', 'attributes']);
?>
      <div class="d-flex ms-3" method="get">
        <div class="input-group">
          <input type="search" class="form-control" name="q" placeholder="Search results" value="<?= ISLE\ViewUtility::queryParams()['q'] ?? '' ?>" aria-label="Search results">
          <button type="submit" class="btn btn-primary"><i class="bi-search"></i></button>
        </div>
<?php
if ($_SESSION['user']['role'] == ISLE\DataModels\Role::ADMINISTRATOR) {
    if (isset($query_params['user'])) {
        $query_params['user_name'] = ISLE\Service::executeStatement('
SELECT `name`
FROM `'. ISLE\Settings::get('table_prefix') . 'users`
WHERE `id` = ?
            ', [['value' => $query_params['user'], 'type' => \PDO::PARAM_INT]])->fetchColumn();
    }
?>
        <div class="input-group ms-3">
          <input type="text" class="form-control singular" name="user_name" data-autocomplete="users" data-target="user" placeholder="Filter by user" value="<?= htmlspecialchars($query_params['user_name'] ?? ''); ?>"<?= ($query_params['user_name'] ?? false) ? ' readonly' : '' ?>>
          <?= ($query_params['user_name'] ?? false) ? '<div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>' : '' ?>
          <input type="hidden" id="user" name="user" value="<?= htmlspecialchars($query_params['user'] ?? ''); ?>">
          <div class="input-group-text"><i class="bi-person-circle"></i></div>
        </div>
<?php
} else if (isset($query_params['user']) && $query_params['user'] == $_SESSION['user']['id']) {
    $query_params['user_name'] = $_SESSION['user']['name'];
?>
        <div class="input-group ms-3">
          <div class="input-group-text form-control overflow-hidden">
            <span class="ms-4"><?= htmlspecialchars($_SESSION['user']['name'] ?? '') ?></span>
          </div>
          <div class="btn position-absolute start-0 bottom-0" data-role="remove" data-target=".input-group"><i class="bi-x-lg"></i></div>
          <input type="hidden" id="user" name="user" value="<?= htmlspecialchars($query_params['user'] ?? ''); ?>">
          <div class="input-group-text"><i class="bi-person-circle"></i></div>
        </div>
<?php
}
?>
        <div class="input-group ms-3">
          <div class="input-group-text">
            <input class="form-check-input mt-0" type="checkbox" id="overdue" name="overdue"<?= ($query_params['overdue'] ?? false) ? ' checked' : '' ?>>
            <label for="overdue" class="ms-2">Overdue</label>
            <i class="bi-alarm ms-2"></i>
          </div>
        </div>
      </div>
<?php
$checked_out = ISLE\Service::executeStatement(
    '
  SELECT COUNT(*)
  FROM `' . ISLE\Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN (SELECT `asset`, MAX(`ts`) AS `ts` FROM `' . ISLE\Settings::get('table_prefix') . 'transactions` GROUP BY `asset`) AS `last_transactions`
    ON `transactions`.`asset` = `last_transactions`.`asset`
    AND `transactions`.`ts` = `last_transactions`.`ts`
WHERE
  `transactions`.`user` = ?
  AND `transactions`.`type` = ?
    ',
    [
        ['value' => $_SESSION['user']['id'], 'type' => PDO::PARAM_INT],
        ['value' => ISLE\DataModels\TransactionType::CHECK_OUT, 'type' => PDO::PARAM_INT]
    ]
)->fetchColumn();
if ($checked_out && $_SESSION['user']['role'] >= ISLE\DataModels\Role::USER) {
    echo '
      <div class="flex-grow-1 text-end">
        <button type="button" class="btn btn-secondary ms-2" title="Returns"' . (count($_SESSION['returns']) ? '' : ' disabled') . ' data-cart="returns">
          <i class="bi-cart-fill"></i>
          <span class="badge bg-warning ms-2">' . ISLE\ViewUtility::format(count($_SESSION['returns'])) . '</span>
        </button>
      </div>';
}
?>
    </div>
    <div class="row py-3">
<?php
?>
      <div class="col-auto">
        <label for="manufacturers[]" class="fw-bold">Manufacturer</label>
        <select class="form-select" name="manufacturers[]" multiple>
<?php
$stmt = ISLE\Service::executeStatement('SELECT * FROM `' . ISLE\Settings::get('table_prefix') . 'manufacturers` ORDER BY `name`');
$any_selected = false;
foreach ($stmt as $manufacturer) {
    $selected = in_array($manufacturer['id'], $query_params['manufacturers'] ?? []) ? ' selected' : '';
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
$stmt = ISLE\Service::executeStatement('SELECT DISTINCT `series` FROM `' . ISLE\Settings::get('table_prefix') . 'models` ORDER BY `series`');
$any_selected = false;
while (($series = $stmt->fetchColumn()) !== false) {
    $selected = in_array($series, $query_params['series'] ?? []) ? ' selected' : '';
    $any_selected = $any_selected || $selected;
    if (is_null($series)) {
        echo '
          <option class="fst-italic" value=""' . $selected . '>' . ISLE\ViewUtility::NULL_LABEL . '</option>';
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
$stmt = ISLE\Service::executeStatement('SELECT DISTINCT `model` FROM `' . ISLE\Settings::get('table_prefix') . 'models` ORDER BY `model`');
$any_selected = false;
while (($model = $stmt->fetchColumn()) !== false) {
    $selected = in_array($model, $query_params['models'] ?? []) ? ' selected' : '';
    $any_selected = $any_selected || $selected;
    echo '
          <option' . $selected . '>' . $model . '</option>';
}
?>
        </select>
        <a href="#" data-role="clear" class="link-secondary<?= $any_selected ? '' : ' d-none'; ?>">Clear</a>
      </div>
<?php
ISLE\ViewUtility::attributeSelects(array_keys($query_params['attributes'] ?? []));
?>
      <div class="col-auto d-flex align-items-start flex-column mt-4">
        <input type="text" class="form-control" data-autocomplete="attributes" data-target="attribute" placeholder="Add Attribute...">
        <input type="hidden" id="attribute">
        <button type="submit" class="btn btn-primary mt-4"><i class="bi-funnel me-2"></i>Apply</button>
      </div>
    </div>
   </form>
<?php
if ($count) {
    echo '
    <div class="table-responsive">
      <table data-node="asset" class="table table-striped table-hover align-middle">
        <thead>
          <tr>
            <th scope="col"></th>
            <th scope="col"></th>
            <th scope="col">Manufacturer' . ISLE\ViewUtility::sortLink('manufacturer', $sort_fields) . '</th>
            <th scope="col">Series' . ISLE\ViewUtility::sortLink('series', $sort_fields) . '</th>
            <th scope="col">Model' . ISLE\ViewUtility::sortLink('model', $sort_fields) . '</th>
            <th scope="col">Description' . ISLE\ViewUtility::sortLink('description', $sort_fields) . '</th>
            <th scope="col">Serial' . ISLE\ViewUtility::sortLink('serial', $sort_fields) . '</th>
            <th scope="col">Details</th>
            <th scope="col">URL</th>
            <th scope="col"></th>
            <th scope="col"></th>
          </tr>
        </thead>
        <tbody>';
    $stmt = ISLE\Service::executeStatement(
        '
  SELECT
    `assets`.`id`,
    `assets`.`serial`,
    `manufacturers`.`name` AS `manufacturer`,
    `models`.`model`,
    `models`.`series`,
    `models`.`description`,
    `models`.`image`,
    `models`.`url`,
    `locations`.`name` AS `location`,
    `transactions`.`type` AS `transaction_type`,
    `transactions`.`returning`,
    `users`.`id` AS `user_id`,
    `users`.`name` AS `user_name`,
    `users`.`email` AS `user_email`
  FROM `' . ISLE\Settings::get('table_prefix') . 'assets` AS `assets`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'locations` AS `locations`
    ON `assets`.`location` = `locations`.`id`
  LEFT JOIN (
    SELECT `asset`, MAX(`ts`) AS `ts`
    FROM `' . ISLE\Settings::get('table_prefix') . 'transactions`
    GROUP BY `asset`
  ) AS `last_transactions`
    ON `assets`.`id` = `last_transactions`.`asset`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'transactions` AS `transactions`
    ON
      `transactions`.`asset` = `last_transactions`.`asset`
      AND `transactions`.`ts` = `last_transactions`.`ts`
  LEFT JOIN `' . ISLE\Settings::get('table_prefix') . 'users` AS `users`
    ON `transactions`.`user` = `users`.`id`
  ' . $filter['clause'] . '
  ' . ISLE\ViewUtility::sortClause($sort_fields) . '
  ' . ISLE\ViewUtility::limitClause($count) . '
        ',
        $filter['params']
    );
    $today = new DateTime('today');
    while ($row = $stmt->fetch()) {
        echo '
          <tr data-id="' . $row['id'] . '">
            <td>';
        if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::CONTRIBUTOR) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }
        echo '</td>
            <td>';
        if ($row['image']) {
            $img_dir = ISLE\Settings::get('web_root') . '/uploads/images/' . substr($row['image'], 0, 2);
            $img_path = $img_dir  . '/' . $row['image'] . '.jpg';
            $thumb_path = str_replace('images', 'images/thumbs', $img_path);
            echo '<a href="' . $img_path . '" target="_blank"><img src="' . $thumb_path . '"></a>';
        }
        echo '  </td>
            <td>' . htmlspecialchars($row['manufacturer']) . '</td>
            <td>' . htmlspecialchars($row['series']) . '</td>
            <td>' . htmlspecialchars($row['model']) . '</td>
            <td>' . htmlspecialchars($row['description']) . '</td>
            <td>' . htmlspecialchars($row['serial']) . '</td>
            <td>
              <a href="' . ISLE\ViewUtility::buildUrl('asset', $row['id']) . '" class="btn btn-sm btn-info">
                <i class="bi-info-circle"></i>
              </a>
            </td>
            <td>
              ' . ($row['url'] ? '<a href="' . $row['url'] . '" target="_blank" class="btn btn-link"><i class="bi-globe2"></i></a>' : '') . '
            </td>
            <td>';
        switch ($row['transaction_type']) {
            case ISLE\DataModels\TransactionType::CHECK_OUT:
                if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::USER) {
                    if ($row['user_id'] == $_SESSION['user']['id']) {
                        $in_returns = in_array($row['id'], $_SESSION['returns']);
                        echo '
              <button class="btn btn-sm btn-warning" title="Check-in" data-transact="' . ISLE\DataModels\TransactionType::CHECK_IN . '">
                <i class="bi-download me-2"></i>Check-in' . ($today > DateTime::createFromFormat('Y-m-d', $row['returning']) ? '<i class="bi-alarm text-danger ms-2" title="Overdue"></i>' : '') . '
              </button>
            </td>
            <td>
              <button class="btn btn-sm btn-success' . ($in_returns ? ' d-none' : '') . '" title="Add to Returns" data-role="add" data-cart="returns">
                <i class="bi-cart-plus"></i>
              </button>
              <button class="btn btn-sm btn-danger' . ($in_returns ? '' : ' d-none') . '" title="Remove from Returns" data-role="remove" data-cart="returns">
                <i class="bi-cart-dash"></i>
              </button>';
                    } else {
                        echo '
              <span title="' . $row['user_name'] . ' until ' . strftime('%x', DateTime::createFromFormat('Y-m-d', $row['returning'])->getTimestamp()) . '">Checked Out</span>
            </td>
            <td>
              <a class="btn btn-secondary btn-sm" href="mailto:' . $row['user_email'] . '" target="_blank" title="' . $row['user_name'] . '"><i class="bi-envelope"></i></a>';
                    }
                } else {
                    echo '
              <span>Checked Out</span>
            </td>
            <td>';
                }
                break;
            case ISLE\DataModels\TransactionType::RESTRICT:
                echo '
              <span class="text-danger">Restricted</span>
            </td>
            <td>';
                if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::ADMINISTRATOR) {
                    echo '
              <button type="button" class="btn btn-sm btn-danger" data-transact="' . ISLE\DataModels\TransactionType::UNRESTRICT . '" title="Unrestrict">
                <i class="bi-unlock"></i>
              </button>';
                }
                break;
            default:
                if ($_SESSION['user']['role'] >= ISLE\DataModels\Role::USER) {
                    $in_cart = in_array($row['id'], $_SESSION['cart']);
                    echo '
              <button class="btn btn-sm btn-primary" title="Check-out" data-transact="' . ISLE\DataModels\TransactionType::CHECK_OUT . '">
                <i class="bi-upload me-2"></i>Check-out
              </button>
            </td>
            <td>
              <button class="btn btn-sm btn-success' . ($in_cart ? ' d-none' : '') . '" title="Add to Cart" data-role="add" data-cart="cart">
                <i class="bi-cart-plus"></i>
              </button>
              <button class="btn btn-sm btn-danger' . ($in_cart ? '' : ' d-none') . '" title="Remove from Cart" data-role="remove" data-cart="cart">
                <i class="bi-cart-dash"></i>
              </button>';
                } else {
                    echo 'Available
            </td>
            <td>';
                }
                break;
        }
        echo '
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
        'text' => 'No' . (count($filter['params']) ? ' matching' : '') . ' assets found.'
    ]);
    echo '
    </div>';
}
?>
  </div>
</div>

