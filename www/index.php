<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';
header('Location: assets' . (Settings::get('short_urls') ? '' : '.php'));
