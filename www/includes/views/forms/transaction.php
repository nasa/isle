<?php

namespace NASA\ISLE;

if (!Service::getUser()->hasRole(DataModels\Role::USER)) {
    throw new \Exception('You are not authorized to make transactions');
}

if (!isset($_SESSION['post']) && isset($_GET['id'])) {

    $row = Service::execute('
  SELECT
    `transactions`.*,
    CONCAT(
      `manufacturers`.`name`,
      " ",
      `models`.`model`,
      " (S/N: ",
      `assets`.`serial`,
      ")"
    ) AS `asset_name`,
    CONCAT(`users`.`name`, " <", `users`.`email`, ">") AS `user_name`
  FROM
    `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN `' . Settings::get('table_prefix') . 'assets` AS `assets`
    ON `transactions`.`asset` = `assets`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'users` AS `users`
    ON `transactions`.`user` = `users`.`id`
  WHERE `transactions`.`id` = ?',
        [['value' => $_GET['id'], 'type' => \PDO::PARAM_INT]]
    )->fetch();

    if (!$row) {
        throw new \Exception('Invalid transaction ID ' . htmlspecialchars($_GET['id']));
    }

    $row['type'] = DataModels\TransactionType::from(intval($row['type'] ?? DataModels\TransactionType::NONE->value));

    if (
        !Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)
        && (
            $row['user'] != Service::getUser()->id
            || $row['type'] != DataModels\TransactionType::CHECK_OUT
        )
    ) {
        throw new \Exception('You are not authorized to edit this transaction');
    }

    $row['location_name'] = ViewUtility::treeStrings('locations', [$row['location']])[0];

} else {

    $row = [
        'asset' => $_SESSION['post']['asset'] ?? ($_GET['asset'] ?? 0),
        'asset_name' => $_SESSION['post']['asset_name'] ?? ($_GET['asset_name'] ?? 0),
//        'id' => $_SESSION['post']['id'] ?? 0,
        'location' => $_SESSION['post']['location'] ?? 0,
        'location_name' => $_SESSION['post']['location_name'] ?? '',
        'notes' => $_SESSION['post']['notes'] ?? '',
        'returning' => $_SESSION['post']['returning'] ?? '',
        'type' => DataModels\TransactionType::from(
            intval(
                $_SESSION['post']['type'] ?? ($_GET['type'] ?? DataModels\TransactionType::NONE->value)
            )
        ),
        'ts' => $_SESSION['post']['ts'] ?? null,
        'user' => $_SESSION['post']['user'] ?? Service::getUser()->id,
        'user_name' => $_SESSION['post']['user_name'] ?? Service::getUser()->name . ' <' . Service::getUser()->email . '>'
    ];

}

if (
    in_array($row['type'], [
        DataModels\TransactionType::RESTRICT,
        DataModels\TransactionType::UNRESTRICT
    ])
    && !Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)
) {
    throw new \Exception('You are not authorized to edit restrictions');
}

if (!$row['asset']) {
    if ($row['type'] == DataModels\TransactionType::CHECK_OUT) {
        if (count(Service::getUserData('cart')) == 0) {
            throw new \Exception('Cart is empty');
        }

        $count = Service::execute('
  SELECT COUNT(*)
  FROM `' . Settings::get('table_prefix') . 'assets` AS `assets`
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
  WHERE
    `assets`.`id` IN (' . implode(',', array_fill(0, count(Service::getUserData('cart')), '?')) . ')
    AND `transactions`.`type` IN (' . DataModels\TransactionType::CHECK_OUT->value . ', ' . DataModels\TransactionType::RESTRICT->value . ')
            ',
            array_map(
                function($asset_id) {
                    return ['value' => $asset_id, 'type' => \PDO::PARAM_INT];
                },
                Service::getUserData('cart')
            )
        )->fetchColumn();
        if ($count) {
            throw new \Exception('Unavailable assets must be removed first');
        }
    }

    if ($row['type'] == DataModels\TransactionType::CHECK_IN && count(Service::getUserData('returns')) == 0) {
        throw new \Exception('Cart is empty');
    }
}

if ($row['type'] == DataModels\TransactionType::NONE) {
    throw new \Exception('Transactions cannot be added manually');
}

ob_start();

?>
<form action="<?= ViewUtility::buildUrl('transactions') ?>" method="post" autocomplete="off" class="needs-validation">
  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
  <input type="hidden" name="referrer" value="<?= $_GET['referrer'] ?? '' ?>">
  <?= isset($row['id']) ? '<input type="hidden" name="id" value="' . $row['id'] . '">' : '' ?>
  <input type="hidden" name="type" value="<?= $row['type']->value ?>">
<?php

if (!isset($_GET['type'])) {
    echo '
  <div class="form-floating">
    <div class="form-control bg-light text-muted">' . $row['ts'] . '</div>
    <label for="type">Timestamp</label>
  </div>
  <div class="form-floating">
    <div class="form-control bg-light text-muted" id="type">' . $row['type']->displayName() . '</div>
    <label for="type">Type</label>
  </div>
  <div class="form-floating">
    <div class="form-control bg-light text-muted" id="asset">' . $row['asset_name'] . '</div>
    <label for="asset">Asset</label>
  </div>';
}

if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
    echo '
  <div class="form-floating">
    <input type="text" name="user_name" class="form-control singular" data-autocomplete="users" data-target="user" value="' . htmlspecialchars($row['user_name']) . '" readonly required>
    <div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>
    <input type="hidden" name="user" id="user" value="' . $row['user'] . '">
    <label for="user">User</label>
  </div>';
}

?>
  <input type="hidden" name="asset" value="<?= $row['asset']; ?>">
  <input id="location" type="hidden" name="location" value="<?= $row['location']; ?>" required>
<?php

if ($row['type'] == DataModels\TransactionType::CHECK_OUT) {
    echo '
  <div class="form-floating">
    <input id="location_name" type="text" name="location_name" class="form-control singular" data-autocomplete="locations" data-target="location" value="' . $row['location_name'] . '"' . ($row['location'] ? ' readonly' : '') . ' required>
    ' . ($row['location'] ? '<div class="btn text-secondary position-absolute bottom-0 start-0" data-role="clear"><i class="bi-x-lg"></i></div>' : '') . '
    <label for="location_name">Location</label>
    <div class="invalid-feedback">Required</div>
  </div>
  <div class="form-floating">
    <input type="date" name="returning" id="returning" class="form-control" value="' . $row['returning'] . '" required>
    <label for="returning">Estimated Return Date</label>
    <div class="invalid-feedback">Required</div>
  </div>';
}

?>
  <div class="form-floating">
    <input type="text" name="notes" id="notes" class="form-control" value="<?= $row['notes']; ?>"<?= $row['type'] == DataModels\TransactionType::CHECK_OUT ? ' required' : ''; ?>>
    <label for="notes">Notes</label>
    <div class="invalid-feedback">Required</div>
  </div>
<?php

if (!isset($row['id']) && $row['type'] == DataModels\TransactionType::CHECK_IN) {

    echo '
  <div class="form-check mt-3">
    <input type="checkbox" class="form-check-input" id="confirmReturned" required>
    <label class="form-check-label" for="confirmReturned">';

    if ($row['asset']) {
        $count = 1;
    } else {
        $count = count(Service::getUserData('returns'));
    }

    echo '
      The asset' . ($count > 1 ? 's have' : ' has'). '  been returned to ';

    if ($count > 1) {
        echo 'thier home locations';
    } else {
        $home_location = Service::execute('
  SELECT `location`
  FROM `' . Settings::get('table_prefix') . 'assets`
  WHERE `id` = ?',
            [['value' => $row['asset'] ?: Service::getUserData('returns')[0], 'type' => \PDO::PARAM_INT]]
        )->fetchColumn();
        echo '<span class="fw-bold">';
        echo ViewUtility::treeStrings('locations', [$home_location])[0];
        echo '</span>';
    }

    echo '
    </label>
  </div>';
}

if (isset($_SESSION['post']['error'])) {
    echo '
  <div class="is-invalid"></div>
  <div class="invalid-feedback">' . htmlspecialchars($_SESSION['post']['error']) . '</div>';
}

?>
</form>
<?= ViewUtility::modal(
    isset($row['id']) ? 'Edit Transaction' :
         (
             $row['type'] == DataModels\TransactionType::NONE ?
                 'Add Transaction' :
                 $row['type']->displayName()
         ),
    ob_get_clean(),
    isset($row['id'])
) ?>
