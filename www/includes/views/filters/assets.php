<?php

namespace NASA\ISLE;

?>
<div class="input-group">
  <div class="input-group-text">
    <input class="form-check-input mt-0" type="checkbox" id="assets" name="assets"<?= QueryString::get('assets') ? ' checked' : '' ?>>
    <label for="assets" class="ms-2">Assets</label>
    <i class="bi-journal-check ms-2"></i>
  </div>
</div>
