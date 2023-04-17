<?php

namespace NASA\ISLE;

?>
<div class="input-group">
  <div class="input-group-text">
    <input class="form-check-input mt-0" type="checkbox" id="overdue" name="overdue"<?= QueryString::get('overdue') ? ' checked' : '' ?>>
    <label for="overdue" class="ms-2">Overdue</label>
    <i class="bi-alarm ms-2"></i>
  </div>
</div>
