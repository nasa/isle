<?php

namespace NASA\ISLE;

Settings::get('hooks')['page_end']();
if (isset($_SESSION['message'])) {
    ViewUtility::alert($_SESSION['message']['type'], $_SESSION['message']['text']);
    unset($_SESSION['message']);
}
?>
    </main>
    <footer class="bg-dark mt-auto py-2">
      <div class="d-flex">
        <div class="col ms-2"><?= Settings::get('footer')['start'] ?? ''; ?></div>
        <div class="col text-center"><?= Settings::get('footer')['center'] ?? ''; ?></div>
        <div class="col text-end me-2"><?= Settings::get('footer')['end'] ?? ''; ?></div>
      </div>
      </div>
    </footer>
    <?= Settings::get('bs_js') ?>
    <script src="<?= Settings::get('web_root'); ?>/scripts/main.js"></script>
    <script>
window['web_root'] = '<?= Settings::get('web_root'); ?>';
<?php
if (isset($_SESSION['js'])) {
    echo "
document.addEventListener('DOMContentLoaded', event => {
" . $_SESSION['js'] . "
})";
    unset($_SESSION['js']);
}
?>
    </script>
  </body>
</html>
