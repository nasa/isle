<?php

namespace NASA\ISLE;

?>
<ul class="btn-toggle-nav list-unstyled my-2">
  <li>
    <button class="btn btn-toggle align-items-center rounded" data-bs-toggle="collapse" data-bs-target="#roles" aria-expanded="false"></button>
    <a href="?<?= QueryString::get()->remove(['role', 'page'])->build() ?>" class="link-dark fw-bold">Roles</a>
    <div class="ms-3 collapse<?= is_null(QueryString::get('role')) ? '' : ' show' ?>" id="roles">
      <ul class="btn-toggle-nav list-unstyled">
<?php

$cases = DataModels\Role::cases();
foreach ($cases as $case) {
    if ($case == DataModels\Role::DOES_NOT_EXIST) {
        continue;
    }
    $bold = (QueryString::get('role') == $case->value) ? ' fw-bold' : '';
    echo '
        <li>
          <button class="btn btn-toggle invisible"></button>
          <a href="?' . QueryString::get()->remove(['page'])->merge(['role' => $case->value])->build() . '" class="link-dark' . $bold . '">
            ' . $case->displayName() . '
          </a>
        </li>';
}

?>
      </ul>
    </div>
  </li>
</ul>
