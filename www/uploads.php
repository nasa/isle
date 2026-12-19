<?php

namespace NASA\ISLE;

require __DIR__ . '/includes/config.php';

if (!isset($_GET['hash'])) {
    throw new \Exception('Attachment hash required');
}
if (!isset($_GET['name'])) {
    throw new \Exception('Attachment name is required');
}
$file = realpath(Settings::get('uploads_path') . '/' . substr($_GET['hash'], 0, 2) . '/' . $_GET['hash']);
if (!file_exists($file)) {
    throw new \Exception('Attachment not found');
}
header('Content-Type: ' . mime_content_type($file));
header('Content-Disposition: attachment; filename="' . $_GET['name'] . '"');
header('Content-Length: ' . filesize($file));
readfile($file);
