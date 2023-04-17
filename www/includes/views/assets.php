<?php

namespace NASA\ISLE;

?>
<div class="d-flex gap-3">
  <aside class="sidebar">
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo ViewUtility::addButton('asset');
} else {
    echo '
<div class="btn">&nbsp;</div>';
}

require __DIR__ . '/filters/status.php';
echo ViewUtility::collapsibleTree('categories');
echo ViewUtility::collapsibleTree('locations');

?>
  </aside>
  <div class="flex-grow-1">
    <div class="d-flex gap-3">
      <form method="get" id="filters">
        <div class="d-flex gap-3">
<?php

echo ViewUtility::hiddenInputs(['sort', 'status', 'categories', 'locations']);

Select::from('
    `' . Settings::get('table_prefix') . 'assets` AS `assets`
    LEFT JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
      ON `assets`.`model` = `models`.`id`
    LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
      ON `models`.`manufacturer` = `manufacturers`.`id`
    LEFT JOIN `' . Settings::get('table_prefix') . 'locations` AS `locations`
      ON `assets`.`location` = `locations`.`id`
    LEFT JOIN (
      SELECT `asset`, MAX(`ts`) AS `ts`
      FROM `' . Settings::get('table_prefix') . 'transactions`
      GROUP BY `asset`
    ) AS `last_transactions`
      ON `assets`.`id` = `last_transactions`.`asset`
    LEFT JOIN `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
      ON
        `transactions`.`asset` = `last_transactions`.`asset`
        AND `transactions`.`ts` = `last_transactions`.`ts`
    LEFT JOIN `' . Settings::get('table_prefix') . 'users` AS `users`
      ON `transactions`.`user` = `users`.`id`
');

if (QueryString::get('status')) {
    switch (QueryString::get('status')) {
        case 'Checked Out':
            $types = DataModels\TransactionType::CHECK_OUT->value;
            break;
        case 'Restricted':
            $types = DataModels\TransactionType::RESTRICT->value;
            break;
        default:
            $types = implode(',', [
                'NULL',
                DataModels\TransactionType::CHECK_IN->value,
                DataModels\TransactionType::UNRESTRICT->value
            ]);
    }
    Select::andWhere('`transactions`.`type` IN (' . $types . ')');
}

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
      ', [['value' => QueryString::get('categories'), 'type' => \PDO::PARAM_INT]]);
}

if (QueryString::get('locations')) {
    Select::andWhere('
  `locations`.`id` IN (
    SELECT `locations`.`id`
    FROM
      `' . Settings::get('table_prefix') . 'locations` AS `locations`,
      `' . Settings::get('table_prefix') . 'locations` AS `ancestors`
    WHERE
      `locations`.`left` BETWEEN `ancestors`.`left` AND `ancestors`.`right`
      AND `ancestors`.`id` = ?
  )
    ', [['value'=> QueryString::get('locations'), 'type' => \PDO::PARAM_INT]]);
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
        OR `assets`.`serial` LIKE ?
        OR `assets`.`serial` LIKE ?
        OR `assets`.`id` IN (
          SELECT DISTINCT `asset`
          FROM `' . Settings::get('table_prefix') . 'asset_attributes`
          WHERE `value` LIKE ?
        )
        OR `models`.`id` IN (
          SELECT DISTINCT `model`
          FROM `' . Settings::get('table_prefix') . 'model_attributes`
          WHERE `value` LIKE ?
        )',
        [
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' =>  QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q'), 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q'), 'type' => \PDO::PARAM_STR]
        ]
    );
}

if (QueryString::get('overdue')) {
    Select::andWhere(
        '`transactions`.`type` = ? AND `transactions`.`returning` < CURDATE()',
        [['value' => DataModels\TransactionType::CHECK_OUT->value, 'type' => \PDO::PARAM_INT]]
    );
}

if (QueryString::get('user')) {
    Select::andWhere(
        '`users`.`id` = ? AND `transactions`.`type` = 1',
        [['value' => QueryString::get('user'), 'type' => \PDO::PARAM_INT]]
    );
}

if (is_array(QueryString::get('manufacturers'))) {
    Select::andWhere(
        '`manufacturers`.`id` IN (' . implode(',', array_fill(0, count(QueryString::get('manufacturers')), '?')) . ')',
        array_map(
            function($manufacturer) {
                return ['value' => $manufacturer, 'type' => \PDO::PARAM_INT];
            },
            QueryString::get('manufacturers')
        )
    );
}

if (QueryString::get('model')) {
    Select::andWhere(
        '`models`.`id` = ?',
        [['value' => QueryString::get('model'), 'type' => \PDO::PARAM_INT]]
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
    Select::andWhere(
        'COALESCE(`models`.`series`, "") IN (' . implode(',', array_fill(0, count(QueryString::get('series')), '?')) . ')',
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
      ) OR `assets`.`id` IN (
        SELECT `asset`
        FROM `' . Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ?
      )
    )';
            $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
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
      ) AND `assets`.`id` NOT IN (
        SELECT `asset`
        FROM `' . Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ?
      )
    )';
            $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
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
      ) OR `assets`.`id` IN (
        SELECT `asset`
        FROM `' . Settings::get('table_prefix') . 'asset_attributes`
        WHERE `attribute` = ? AND `value` IN (' . implode(',', array_fill(0, count($values), '?')) . ')
      )
    )';
        $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
        foreach ($values as $value) {
            $binds[] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }
        $binds[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
        foreach ($values as $value) {
            $binds[] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }
    }
    Select::andWhere(implode(' OR ', $ors), $binds);
}

require __DIR__ . '/filters/search.php';
require __DIR__ . '/filters/user.php';
require __DIR__ . '/filters/model.php';
require __DIR__ . '/filters/overdue.php';
require __DIR__ . '/filters/more.php';
require __dir__ . '/filters/apply.php';

?>
        </div>
        <div class="d-flex gap-3">
<?php

require_once __DIR__ . '/filters/multiple.php';

?>
        </div>
      </form>
<?php

$checked_out = Service::execute('
  SELECT COUNT(*)
  FROM `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN (SELECT `asset`, MAX(`ts`) AS `ts` FROM `' . Settings::get('table_prefix') . 'transactions` GROUP BY `asset`) AS `last_transactions`
    ON `transactions`.`asset` = `last_transactions`.`asset`
    AND `transactions`.`ts` = `last_transactions`.`ts`
WHERE
  `transactions`.`user` = ?
  AND `transactions`.`type` = ?',
    [
        ['value' => Service::getUser()->id, 'type' => \PDO::PARAM_INT],
        ['value' => DataModels\TransactionType::CHECK_OUT->value, 'type' => \PDO::PARAM_INT]
    ]
)->fetchColumn();

if ($checked_out && Service::getUser()->hasRole(DataModels\Role::USER)) {
    echo '
      <div class="flex-grow-1 text-end">
        <button type="button" class="btn btn-secondary ms-2" title="Returns"' . (count(Service::getUserData('returns')) ? '' : ' disabled') . ' data-cart="returns">
          <i class="bi-cart-fill"></i>
          <span class="badge bg-warning ms-2">' . ViewUtility::numberFormat(count(Service::getUserData('returns'))) . '</span>
        </button>
      </div>';
}

?>
    </div>
<?php

if (Select::count()) {

    echo ViewUtility::pagination(Select::count());

    $sort_fields = [
        'manufacturer' => 'ASC',
        'model' => 'ASC',
        'series' => 'ASC',
        'description' => 'ASC',
        'serial' => 'ASC'
    ];

    echo '
    <div class="table-responsive">
      <table data-node="asset" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></th>
            <th scope="col"></th>
            <th scope="col">Manufacturer' . ViewUtility::sortLink('manufacturer', $sort_fields) . '</th>
            <th scope="col">Series' . ViewUtility::sortLink('series', $sort_fields) . '</th>
            <th scope="col">Model' . ViewUtility::sortLink('model', $sort_fields) . '</th>
            <th scope="col">Description' . ViewUtility::sortLink('description', $sort_fields) . '</th>
            <th scope="col">Serial' . ViewUtility::sortLink('serial', $sort_fields) . '</th>
            <th scope="col">Details</th>
            <th scope="col">URL</th>
            <th scope="col"></th>
            <th scope="col"></th>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $stmt = Select::select('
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
    ');

    $today = new \DateTime('today');

    while ($row = $stmt->fetch()) {

        echo '
          <tr data-id="' . $row['id'] . '" class="position-relative">
            <td>';

        if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }

        echo '</td>
            <td>';

        if ($row['image']) {
            $img_dir = Settings::get('web_root') . '/uploads/images/' . substr($row['image'], 0, 2);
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
              <a href="' . ViewUtility::buildUrl('asset', $row['id']) . '" class="btn btn-sm btn-info stretched-link">
                <i class="bi-info-circle"></i>
              </a>
            </td>
            <td>
              ' . ($row['url'] ? '<a href="' . $row['url'] . '" target="_blank" class="btn btn-link"><i class="bi-globe2"></i></a>' : '') . '
            </td>
            <td>';

        switch (DataModels\TransactionType::from($row['transaction_type'] ?? 0)) {
            case DataModels\TransactionType::CHECK_OUT:
                if (Service::getUser()->hasRole(DataModels\Role::USER)) {
                    if ($row['user_id'] == Service::getUser()->id) {
                        $in_returns = in_array($row['id'], Service::getUserData('returns'));

                        echo '
              <button class="btn btn-sm btn-warning" title="Check-in" data-transact="' . DataModels\TransactionType::CHECK_IN->value . '">
                <i class="bi-download me-2"></i>Check-in' . ($today > \DateTime::createFromFormat('Y-m-d', $row['returning']) ? '<i class="bi-alarm text-danger ms-2" title="Overdue"></i>' : '') . '
              </button>
            </td>
            <td>
              <button class="btn btn-sm btn-success border-warning' . ($in_returns ? ' d-none' : '') . '" title="Add to Returns" data-role="add" data-cart="returns">
                <i class="bi-cart-plus"></i>
              </button>
              <button class="btn btn-sm btn-danger border-warning' . ($in_returns ? '' : ' d-none') . '" title="Remove from Returns" data-role="remove" data-cart="returns">
                <i class="bi-cart-dash"></i>
              </button>';
                    } else {
                        echo '
              <span title="' . $row['user_name'] . ' until ' . strftime('%x', \DateTime::createFromFormat('Y-m-d', $row['returning'])->getTimestamp()) . '">Checked out</span>
            </td>
            <td>
              <a class="btn btn-secondary btn-sm" href="mailto:' . $row['user_email'] . '" target="_blank" title="' . $row['user_name'] . '"><i class="bi-envelope"></i></a>';
                    }
                } else {
                    echo '
              <span title="' . $row['user_name'] . ' until ' . strftime('%x', \DateTime::createFromFormat('Y-m-d', $row['returning'])->getTimestamp()) . '">Checked out</span>
            </td>
            <td>';
                }
                break;
            case DataModels\TransactionType::RESTRICT:
                echo '
              <span class="text-danger">Restricted</span>
            </td>
            <td>';

                if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
                    echo '
              <button type="button" class="btn btn-sm btn-danger" data-transact="' . DataModels\TransactionType::UNRESTRICT->value . '" title="Unrestrict">
                <i class="bi-unlock"></i>
              </button>';
                }
                break;
            case DataModels\TransactionType::NONE:
            default:
                if (Service::getUser()->hasRole(DataModels\Role::USER)) {
                    $in_cart = in_array($row['id'], Service::getUserData('cart'));

                    echo '
              <button class="btn btn-sm btn-primary" title="Check-out" data-transact="' . DataModels\TransactionType::CHECK_OUT->value . '">
                <i class="bi-upload me-2"></i>Check-out
              </button>
            </td>
            <td>
              <button class="btn btn-sm btn-success border-primary' . ($in_cart ? ' d-none' : '') . '" title="Add to Cart" data-role="add" data-cart="cart">
                <i class="bi-cart-plus"></i>
              </button>
              <button class="btn btn-sm btn-danger border-primary' . ($in_cart ? '' : ' d-none') . '" title="Remove from Cart" data-role="remove" data-cart="cart">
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

    echo ViewUtility::pagination(Select::count());

} else {

   echo '
    <div class="mt-2">
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' assets found.') . '
    </div>';
}

?>
  </div>
</div>
