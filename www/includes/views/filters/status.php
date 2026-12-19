<?php

namespace NASA\ISLE;

?>
<ul class="btn-toggle-nav list-unstyled my-2">
  <li>
    <button class="btn btn-toggle align-items-center rounded" data-bs-toggle="collapse" data-bs-target="#status" aria-expanded="<?= QueryString::get('status') ? 'true' : 'false' ?>"></button>
    <a href="?<?= QueryString::get()->remove(['status', 'page'])->build() ?>" class="link-dark fw-bold">Status</a>
    <div class="ms-3 collapse<?= is_null(QueryString::get('status')) ? '' : ' show' ?>" id="status">
      <ul class="btn-toggle-nav list-unstyled">
<?php

$statuses = [
    'Available',
    'Checked Out',
    'Restricted'
];

foreach ($statuses as $status) {
    $active = QueryString::get('status') == $status;
    echo '
        <li>
          <button class="btn btn-toggle invisible"></button>
          <a href="?' . ($active ? QueryString::get()->remove(['page', 'status'])->build() : QueryString::get()->merge(['status' => $status])->build()) . '" class="link-dark' . ($active ? ' fw-bold' : '') . '">
            ' . $status . '
          </a>
        </li>';
}

?>
      </ul>
    </div>
  </li>
</ul>
