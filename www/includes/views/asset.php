<?php

namespace NASA\ISLE;

if (!QueryString::get('id')) {
    throw new \Exception('Asset ID is required!');
}

$row = Service::execute('
  SELECT
    `assets`.`id`,
    `assets`.`model`,
    `assets`.`location`,
    `assets`.`serial`,
    `manufacturers`.`name` AS `manufacturer`,
    `models`.`model` AS `model_name`,
    `models`.`series`,
    `models`.`description`,
    `models`.`url`,
    `models`.`image`
  FROM `' . Settings::get('table_prefix') . 'assets` AS `assets`
  LEFT JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
    ON `models`.`manufacturer` = `manufacturers`.`id`
  WHERE `assets`.`id` = ?
  GROUP BY `assets`.`id`',
    [['value' => QueryString::get('id'), 'type' => \PDO::PARAM_INT]]
)->fetch();

if (!$row) {
    throw new \Exception('Asset ID ' . htmlspecialchars(QueryString::get('id')) . ' does not exist!');
}

$row['location'] = ViewUtility::treeStrings('locations', [$row['location']])[0];
$row['categories'] = ViewUtility::categoryTreeStrings($row['model']);
$row['model_attachments'] = Service::getModelAttachments(intval($row['model']));
$row['model_attributes'] = Service::getModelAttributes(intval($row['model']));
$row['asset_attachments'] = Service::getAssetAttachments(intval($row['id']));
$row['asset_attributes'] = Service::getAssetAttributes(intval($row['id']));

if ($row['image']) {
    echo '
<img class="me-3 float-start" src="' . Settings::get('web_root') . '/uploads/images/' . substr($row['image'], 0, 2) . '/' . $row['image'] . '.jpg">';
}

?>
<h5 class="border-bottom border-2 text-secondary text-nowrap">
  Model Information
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo '
    <button type="button" class="btn" data-node="model" data-id="' . $row['model'] . '" data-role="edit">
      <i class="bi-pencil-square text-secondary"></i>
    </button>';
}

?>
</h5>
<dl class="row">
  <dt class="col-xl-2">Manufacturer</dt>
  <dd class="col-xl-10"><?= $row['manufacturer']; ?></dd>
  <dt class="col-xl-2">Model</dt>
  <dd class="col-xl-10"><?= $row['model_name']; ?></dd>
  <dt class="col-xl-2">Series</dt>
  <dd class="col-xl-10"><?= $row['series']; ?></dd>
  <dt class="col-xl-2">Description</dt>
  <dd class="col-xl-10"><?= $row['description']; ?></dd>
<?php

if ($row['url']) {
    echo '
  <dt class="col-xl-2">URL</dt>
  <dd class="col-xl-10"><a href="' . $row['url'] . '" target="_blank">' . $row['url'] . '<i class="bi-box-arrow-up-right ms-2"></i></a></dd>';
}

if ($row['categories']) {
    echo '
  <dt class="col-xl-2">Categories</dt>
  <dd class="col-xl-10">';
    if (count($row['categories']) > 1) {
        echo '
    <ul class="mb-0 list-unstyled">';
        foreach ($row['categories'] as $category) {
            echo '
      <li>' . $category . '</li>';
        }
        echo '
    </ul>';
    } else {
        echo $row['categories'][0];
    }
    echo '</dd>';
}

if ($row['model_attributes']) {
    echo '
  <dt class="col-xl-2">Attributes</dt>
  <dd class="col-xl-10">
    <dl class="row mb-0 pt-1 bg-light rounded-pill">';
    foreach ($row['model_attributes'] as $attribute) {
        echo '
      <dt class="col-auto">' . $attribute['name'] . '</dt>
      <dd class="col-auto">' . $attribute['value'] . '</dd>';
    }
    echo '
    </dl>
  </dd>';
}

if ($row['model_attachments']) {
    echo '
  <dt class="col-xl-2">Attachments</dt>
  <dd class="col-xl-10">
    ' . ViewUtility::listAttachments($row['model_attachments']);
}

?>
</dl>
<h5 class="border-bottom border-2 text-secondary text-nowrap">
  Asset Information
<?php

if (Service::getUser()->hasRole(DataModels\Role::CONTRIBUTOR)) {
    echo '
  <button type="button" class="btn" data-node="asset" data-id="' . $row['id'] . '" data-role="edit">
    <i class="bi-pencil-square text-secondary"></i>
 </button>';
}

?>
</h5>
<dl class="row">
  <dt class="col-xl-2">Serial</dt>
  <dd class="col-xl-10"><?= $row['serial']; ?></dd>
  <dt class="col-xl-2">Home Location</dt>
  <dd class="col-xl-10"><?= $row['location']; ?></dd>
  <dt class="col-xl-2">Status</dt>
  <dd class="col-xl-10" data-id="<?= $row['id']; ?>">
<?php

$last_transaction = Service::execute('
  SELECT
    `transactions`.`type`,
    `transactions`.`returning`,
    `users`.*
  FROM `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN `' . Settings::get('table_prefix') . 'users` AS `users`
    ON `users`.`id` = `transactions`.`user`
  WHERE `asset` = ?
  ORDER BY `ts` DESC
  LIMIT 1',
        [['value' => $row['id'], 'type' => \PDO::PARAM_INT]]
)->fetch();

if (
    !$last_transaction
    || in_array(
        DataModels\TransactionType::from($last_transaction['type']),
        [DataModels\TransactionType::CHECK_IN, DataModels\TransactionType::UNRESTRICT]
    )
) {

    echo 'Idle';

    if (Service::getUser()->hasRole(DataModels\Role::USER)) {
        echo '
    <button class="btn btn-sm btn-primary ms-2" data-transact="' . DataModels\TransactionType::CHECK_OUT->value . '">
      <i class="bi-upload me-2"></i>Check-out
    </button>';
    }

    if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
        echo '
    <button class="btn btn-sm btn-danger ms-2" data-transact="' . DataModels\TransactionType::RESTRICT->value . '">
      <i class="bi-lock me-1"></i>Restrict
    </button>';
    }

} elseif (DataModels\TransactionType::from($last_transaction['type']) == DataModels\TransactionType::CHECK_OUT) {

    echo 'Checked out';

    if (Service::getUser()->hasRole(DataModels\Role::USER)) {
        if (Service::getUser()->id == $last_transaction['id']) {
          echo ' to you';
        } else {
          echo ' by <a href="mailto:' . $last_transaction['email'] . '" target="_blank">' . $last_transaction['name'] . '</a>';
        }

        $due_date = \DateTime::createFromFormat('Y-m-d', $last_transaction['returning']);

        echo ' until <span' . ($due_date < new \DateTime('today') ? ' class="text-danger" title="Overdue"' : '') . '>' . strftime('%x', $due_date->getTimestamp()) . '</span>';
    }
    if (
        (
            Service::getUser()->id == $last_transaction['id']
            && Service::getUser()->hasRole(DataModels\Role::USER)
        )
        || Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)
    ) {
        echo '
    <button class="btn btn-sm btn-warning ms-2" data-transact="' . DataModels\TransactionType::CHECK_IN->value . '">
      <i class="bi-download me-2"></i>Check-in
    </button>';
    }
} else { // DataModelsTransactionType::RESTRICT

    echo '<span class="text-danger">Restricted</span>';

    if (Service::getUser()->hasRole(DataModels\Role::ADMINISTRATOR)) {
        echo '
    <button class="btn btn-sm btn-danger ms-2" data-transact="' . DataModels\TransactionType::UNRESTRICT->value . '">
      <i class="bi-unlock me-1"></i>Unrestrict
    </button>';
    }
}
?>
      </dd>
<?php

if ($row['asset_attributes']) {

    echo '
  <dt class="col-xl-2">Attributes</dt>
  <dd class="col-xl-10">
    <dl class="row mb-0 pt-2 bg-light rounded">';

    foreach ($row['asset_attributes'] as $attribute) {
        echo '
      <dt class="col-auto">' . $attribute['name'] . '</dt>
      <dd class="col">' . $attribute['value'] . '</dd>
      <dd class="w-100 mb-0"></dd>';
    }

    echo '
    </dl>
  </dd>';
}

if ($row['asset_attachments']) {
    echo '
  <dt class="col-xl-2">Attachments</dt>
  <dd class="col-xl-10">
    ' . ViewUtility::listAttachments($row['asset_attachments']);
}

?>
</dl>
<?php

if (Service::getUser()->hasRole(DataModels\Role::USER)) {

    echo '
<h5 class="border-bottom border-2 text-secondary" style="clear: both">Transactions</h5>';

    Select::from('
  `' . Settings::get('table_prefix') . 'transactions` AS `transactions`
  LEFT JOIN `' . Settings::get('table_prefix') . 'transaction_types` AS `transaction_types`
    ON `transactions`.`type` = `transaction_types`.`value`
  LEFT JOIN `' . Settings::get('table_prefix') . 'users` AS `users`
    ON `transactions`.`user` = `users`.`id`
    ');

    Select::andWhere(
        '`asset` = ?',
        [['value' => $row['id'], 'type' => \PDO::PARAM_INT]]
    );

    if (Select::count()) {

      $sort_fields = [
        'ts' => 'DESC',
        'type' => 'ASC',
        'user_name' => 'ASC',
        'returning' => 'ASC',
        'notes' => 'ASC',
      ];

        echo '
  ' . ViewUtility::pagination(Select::count()) . '
<div class="table-responsive">
  <table class="table table-striped table-hover mb-0">
    <thead>
      <tr>
        <th scope="col">Timestamp' . ViewUtility::sortLink('ts', $sort_fields, 'numeric') . '</td>
        <th scope="col">Action' . ViewUtility::sortLink('type', $sort_fields) . '</td>
        <th scope="col">User' . ViewUtility::sortLink('user_name', $sort_fields) . '</td>
        <th scope="col">Returning' . ViewUtility::sortLink('returning', $sort_fields, 'numeric') . '</td>
        <th scope="col">Notes' . ViewUtility::sortLink('notes', $sort_fields) . '</td>
      </tr>
    </thead>
    <tbody>';

        Select::orderBy($sort_fields);
        $stmt = Select::select('
  `transactions`.`ts`,
  `transactions`.`type`,
  `users`.`name` AS `user_name`,
  `transactions`.`returning`,
  `transactions`.`notes`
        ');

        while ($transaction = $stmt->fetch()) {
            echo '
      <tr>
        <td>' . $transaction['ts'] . '</td>
        <td>' . DataModels\TransactionType::from(intval($transaction['type']))->displayName() . '</td>
        <td>' . $transaction['user_name'] . '</td>
        <td>' . $transaction['returning'] . '</td>
        <td>' . $transaction['notes'] . '</td>
      </tr>';
        }

        echo '
    </tbody>
  </table>
</div>
  ' . ViewUtility::pagination(Select::count());

    } else {
        echo '<div class="fst-italic">No transactions found</div>';
    }
}

?>
