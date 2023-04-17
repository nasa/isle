<?php

namespace NASA\ISLE;

?>
<ul class="btn-toggle-nav list-unstyled my-2">
  <li>
    <button class="btn btn-toggle align-items-center rounded" data-bs-toggle="collapse" data-bs-target="#types" aria-expanded="false"></button>
    <a href="?<?= QueryString::get()->remove(['type', 'page'])->build() ?>" class="link-dark fw-bold">Types</a>
    <div class="ms-3 collapse<?= is_null(QueryString::get('type')) ? '' : ' show' ?>" id="types">
      <ul class="btn-toggle-nav list-unstyled">
<?php

$types = DataModels\TransactionType::cases();

foreach ($types as $type) {

    if ($type == DataModels\TransactionType::NONE) {
        continue;
    }

    $bold = QueryString::get('type') == $type->value ? ' fw-bold' : '';
    echo '
        <li>
          <button class="btn btn-toggle invisible"></button>
          <a href="?' . QueryString::get()->merge(['type' => $type->value])->remove(['page'])->build() . '" class="link-dark' . $bold . '">
            ' . $type->displayName() . '
          </a>
        </li>';
}

?>
      </ul>
    </div>
  </li>
</ul>
