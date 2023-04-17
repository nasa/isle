<?php

namespace NASA\ISLE;

require_once 'includes/config.php';
header('Location: assets' . (Settings::get('short_urls') ? '' : '.php'));
