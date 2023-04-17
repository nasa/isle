<?php

namespace NASA\ISLE;

$cart = $_REQUEST['html'];

if (count(Service::getUserData($cart)) == 0) {
  throw new \Exception(ucfirst($cart) . ' is empty');
}

?>
<div class="offcanvas offcanvas-end" tabindex="-1" aria-labelledby="offcanvasHeaderLabel">
  <div class="offcanvas-header">
    <h5 id="offcanvasHeaderLabel"><?= ucfirst($cart); ?></h5>
    <button type="button" class="btn btn-<?= $cart == 'cart' ? 'primary' : 'warning'; ?>"
      data-transact="<?= ($cart == 'cart' ? DataModels\TransactionType::CHECK_OUT : DataModels\TransactionType::CHECK_IN)->value ?>" data-id="0">
      <i class="bi-arrow-<?= $cart == 'cart' ? 'up' : 'down'; ?>-circle me-1"></i>
      Check-<?= $cart == 'cart' ? 'out' : 'in'; ?>
    </button>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body">
<?php

$stmt = Service::execute('
  SELECT
    `assets`.*,
    `models`.`description`,
    COALESCE(`transactions`.`type`, ' . DataModels\TransactionType::NONE->value . ') AS `type`,
    `transactions`.`user`,
    `uploads`.`hash` AS `image`
  FROM `' . Settings::get('table_prefix') . 'assets` AS `assets`
  JOIN `' . Settings::get('table_prefix') . 'models` AS `models`
    ON `assets`.`model` = `models`.`id`
  LEFT JOIN `' . Settings::get('table_prefix') . 'uploads` AS `uploads`
    ON `models`.`image` = `uploads`.`hash`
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
  WHERE `assets`.`id` IN (' . implode(',', array_fill(0, count(Service::getUserData($cart)), '?')) . ')',
    array_map(
        function($asset_id) {
            return ['value' => $asset_id, 'type' => \PDO::PARAM_INT];
        },
        Service::getUserData($cart)
    )
);

if ($stmt) {
    echo '
<table class="table">
  <tbody>';
    while ($asset = $stmt->fetch()) {
        $available = DataModels\TransactionType::from($asset['type'])->isAvailable() || $asset['user'] == Service::getUser()->id;
        echo '
    <tr data-id="' . $asset['id'] . '"' . ($available ? '' : ' class="text-muted text-decoration-line-through" title="No longer available"') . '>
      <td class="pb-3">';
        if (!empty($asset['image'])) {
            $img_path = Settings::get('web_root') . '/uploads/images/thumbs/' . substr($asset['image'], 0, 2) . '/' . $asset['image'] . '.jpg';
            echo '<img class="float-start me-2"src="' . $img_path . '">';
        }
        echo '
          <span class="fw-bold float-end mx-2">' . $asset['serial'] . '</span>
          <span class="align-bottom">' . $asset['description'] . '</span>
      </td>
      <td>
        <button class="btn btn-sm btn-danger" title="Remove from ' . ucfirst($cart) . '" data-role="remove">
          <i class="bi-cart-dash"></i>
        </button>
      </td>
    <tr>';
    }
    echo '
  </tbody>
</table>';
} else {
    echo 'Your cart is empty';
}

?>
  <button type="button" class="btn btn-danger" data-role="empty"><i class="bi-cart-x me-2"></i>Empty Cart</button>
  </div>
</div>
