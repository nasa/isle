<?php

namespace NASA\ISLE;

?>
<div class="d-flex gap-3">
  <aside class="sidebar">
    <div class="btn pe-none">&nbsp;</div>
<?php

require __DIR__ . '/filters/type.php';

?>
  </aside>
  <div class="d-table flex-grow-1">
   <form method="get" id="filters">
    <div class="d-flex gap-3">
<?php

echo ViewUtility::hiddenInputs(['sort', 'type']);

Select::from('
  `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN `' . Settings::get('table_prefix') . 'transaction_types` AS `transaction_types`
    ON `transactions`.`type` = `transaction_types`.`value`
  LEFT JOIN `' . Settings::get('table_prefix') . 'users` AS `users`
    ON `transactions`.`user` = `users`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'assets` AS `assets`
    ON `transactions`.`asset` = `assets`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `manufacturers`.`id` = `models`.`manufacturer`
');

if (QueryString::get('type')) {
    Select::andWhere(
        '`transaction_types`.`value` = ?',
        [['value' => QueryString::get('type'), 'type' => \PDO::PARAM_INT]]
    );
}

if (QueryString::get('user')) {
    Select::andWhere(
        '`users`.`id` = ?',
        [['value' => QueryString::get('user'), 'type' => \PDO::PARAM_INT]]
   );
}

if (QueryString::get('model')) {
    Select::andWhere(
        '`models`.`id` = ?',
        [['value' => QueryString::get('model'), 'type' => \PDO::PARAM_INT]]
    );
}

if (QueryString::get('q')) {
    Select::andWhere('
  `transactions`.`ts` LIKE ?
  OR `transactions`.`returning` LIKE ?
  OR `users`.`name` LIKE ?
  OR `users`.`name` LIKE ?
  OR `users`.`email` LIKE ?
  OR `users`.`email` LIKE ?
  OR `manufacturers`.`name` LIKE ?
  OR `manufacturers`.`name` LIKE ?
  OR `models`.`model` LIKE ?
  OR `models`.`model` LIKE ?
  OR `models`.`series` LIKE ?
  OR `models`.`series` LIKE ?
  OR `models`.`description` LIKE ?
  OR `models`.`description` LIKE ?
  OR `assets`.`serial` LIKE ?
  OR `assets`.`serial` LIKE ?
  OR `transactions`.`notes` LIKE ?
  OR `transactions`.`notes` LIKE ?
        ',
        [
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR]
        ]
    );
}

require __DIR__ . '/filters/search.php';
require __DIR__ . '/filters/user.php';
require __DIR__ . '/filters/model.php';
require __dir__ . '/filters/apply.php';

?>
      </form>
    </div>
<?php

if (Select::count()) {

    $sort_fields = [
      'ts' => 'DESC',
      'type' => 'ASC',
      'user_name' => 'ASC',
      'model' => 'ASC',
      'serial' => 'ASC',
      'returning' => 'ASC',
      'notes' => 'ASC'
    ];

    echo ViewUtility::pagination(Select::count());

    echo '
    <div class="table-responsive">
      <table data-node="transaction" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></td>
            <th scope="col">Timestamp' . ViewUtility::sortLink('ts', $sort_fields, 'numeric') . '</td>
            <th scope="col">Type' . ViewUtility::sortLink('type', $sort_fields) . '</td>
            <th scope="col">User' . ViewUtility::sortLink('user_name', $sort_fields) . '</td>
            <th scope="col">Model' . ViewUtility::sortLink('model', $sort_fields) . '</td>
            <th scope="col">Serial' . ViewUtility::sortLink('serial', $sort_fields) . '</td>
            <th scope="col">Asset</th>
            <th scope="col">Returning' . ViewUtility::sortLink('returning', $sort_fields, 'numeric') . '</td>
            <th scope="col">Notes' . ViewUtility::sortLink('notes', $sort_fields) . '</td>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $stmt = Select::select('
  `transactions`.`id`,
  `transactions`.`ts`,
  `transactions`.`type`,
  `transactions`.`asset`,
  `users`.`id` AS `user_id`,
  `users`.`name` AS `user_name`,
  CONCAT_WS(" ", `manufacturers`.`name`, `models`.`model`, `models`.`description`) AS `model`,
  `assets`.`serial`,
  `transactions`.`returning`,
  `transactions`.`notes`
    ');

    while ($row = $stmt->fetch()) {

        echo '
          <tr data-id="' . $row['id'] . '" class="position-relative">
            <td>';

        if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
            echo '<button type="button" class="btn" data-role="edit"><i class="bi-pencil-square"></i></button>';
        }

        echo '</td>
            <td>' . $row['ts'] . '</td>
            <td>' . DataModels\TransactionType::from(intval($row['type']))->displayName() . '</td>
            <td>' . htmlspecialchars($row['user_name']) . '</td>
            <td>' . htmlspecialchars($row['model']) . '</td>
            <td>' . htmlspecialchars($row['serial']) . '</td>
            <td>
                <a href="' . ViewUtility::buildUrl('asset', $row['asset']) . '" class="btn btn-sm btn-info stretched-link">
                    <i class="bi-info-circle"></i></button>
                </a>
            </td>
            <td>' . $row['returning'] . '</td>
            <td>' . htmlspecialchars($row['notes']) . '</td>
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
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' transactions found.') . '
    </div>';

}

?>
  </div>
</div>
