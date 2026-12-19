<?php

namespace NASA\ISLE;

?>
<div class="d-flex">
  <aside class="sidebar pe-3">
    <a href="#" class="btn btn-primary" data-form="user">
      <i class="bi-plus-lg me-1"></i>
      Add User
    </a>
<?php

require __DIR__ . '/filters/roles.php';

?>
  </aside>
  <div class="d-table flex-grow-1">
   <form method="get" id="filters">
    <div class="d-flex gap-3">
<?php

echo ViewUtility::hiddenInputs(['sort', 'roles']);

Select::from('
  `' . Settings::get('table_prefix') . 'users` AS `users`
  LEFT JOIN `' . Settings::get('table_prefix') . 'roles` AS `roles`
    ON `users`.`role` = `roles`.`value`
  LEFT JOIN `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
    ON `users`.`id` = `transactions`.`user`
  LEFT JOIN (SELECT `asset`, MAX(`ts`) AS `ts` FROM `' . Settings::get('table_prefix') . 'transactions` GROUP BY `asset`) AS `last_transactions`
    ON `transactions`.`asset` = `last_transactions`.`asset`
    AND `transactions`.`ts` = `last_transactions`.`ts`
    ');

if (QueryString::get('role')) {
    Select::andWhere(
        '`users`.`role` = ?',
        [['value' => QueryString::get('role'), 'type' => \PDO::PARAM_INT]]
    );
}

if (QueryString::get('q')) {
    Select::andWhere('
  `users`.`name` LIKE ?
  OR `users`.`name` LIKE ?
  OR `users`.`email` LIKE ?
  OR `users`.`email` LIKE ?
        ',
        [
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR],
            ['value' => '% ' . QueryString::get('q') . '%', 'type' => \PDO::PARAM_STR]
        ]
    );
}

Select::groupBy('`users`.`id`');

require __DIR__ . '/filters/search.php';

?>
    </div>
   </form>
<?php

if (Select::count()) {

    $sort_fields = [
        'name' => 'ASC',
        'email' => 'ASC',
        'role' => 'ASC',
        'assets' => 'ASC'
    ];

    echo ViewUtility::pagination(Select::count());

    echo '
    <div class="table-responsive">
      <table data-node="user" class="table table-striped table-hover align-middle mb-0">
        <thead>
          <tr>
            <th scope="col"></td>
            <th scope="col">Name' . ViewUtility::sortLink('name', $sort_fields) . '</td>
            <th scope="col">Email' . ViewUtility::sortLink('email', $sort_fields) . '</td>
            <th scope="col">Role' . ViewUtility::sortLink('role', $sort_fields) . '</td>
            <th scope="col">Assets' . ViewUtility::sortLink('assets', $sort_fields, 'numeric') . '</td>
          </tr>
        </thead>
        <tbody>';

    Select::orderBy($sort_fields);
    $stmt = Select::select('
  `users`.`id`,
  `users`.`name`,
  `users`.`email`,
  CONCAT(UCASE(LEFT(`roles`.`name`, 1)), LCASE(SUBSTRING(`roles`.`name`, 2))) AS `role`,
  SUM(
    CASE
      WHEN
        `last_transactions`.`asset` IS NOT NULL
        AND `transactions`.`type` = ' . DataModels\TransactionType::CHECK_OUT->value . '
      THEN 1
      ELSE 0
    END
  ) AS `assets`
        ');

    while ($row = $stmt->fetch()) {
        echo '
          <tr data-id="' . $row['id'] . '">
            <td><button class="btn" data-role="edit"><i class="bi-pencil-square"></i></button></td>
            <td>' . htmlspecialchars($row['name']) . '</td>
            <td>' . htmlspecialchars($row['email']) . '</td>
            <td>' . $row['role'] . '</td>
            <td>
              <a class="btn btn-sm btn-info" href="' . ViewUtility::buildUrl('assets') . '?user=' . $row['id'] . '" title="Find Assets">
                <span class="badge bg-secondary me-1">' . $row['assets'] . '</span>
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
      ' . ViewUtility::alert('info', 'No' . (Select::hasWhere() ? ' matching' : '') . ' users found.') . '
    </div>';
}

?>
  </div>
</div>
