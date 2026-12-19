<?php

namespace NASA\ISLE;

?>
<div class="input-group">
  <input type="search" class="form-control" name="q" placeholder="Search results" value="<?= htmlspecialchars(QueryString::get('q') ?? '') ?>" aria-label="Search results">
  <button type="submit" class="btn btn-primary"><i class="bi-search"></i></button>
</div>
