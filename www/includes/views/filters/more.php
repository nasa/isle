<?php

namespace NASA\ISLE;

$show = (
    QueryString::get('manufacturers') ||
    QueryString::get('series') ||
    QueryString::get('model') ||
    QueryString::get('attributes')
) ? 'true' : 'false';

?>
<button type="button" class="btn btn-secondary" data-bs-toggle="collapse" data-bs-target="#multiple" aria-expanded="<?= $show ?>" aria-controls="multiple">
  More...
</button>
