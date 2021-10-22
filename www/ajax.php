<?php

$errors = [
    0 => 'There is no error, the file uploaded with success',
    1 => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
    2 => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
    3 => 'The uploaded file was only partially uploaded',
    4 => 'No file was uploaded',
    6 => 'Missing a temporary folder',
    7 => 'Failed to write file to disk.',
    8 => 'A PHP extension stopped the file upload.',
];

$response = new stdClass();
try {
    require_once 'includes/config.php';
    switch ($_REQUEST['method'] ?? '(none provided)') {
        case 'autocomplete':
            if (!isset($_GET['field']) || !isset($_GET['term'])) {
                throw new Exception('Autocomplete field and term are required');
            }
            $response->term = $_GET['term'];
            $response->results = ISLE\ViewUtility::autocomplete($_GET['field'], $_GET['term']);
            break;
        case 'cart':
        case 'returns':
            switch ($_REQUEST['action']) {
                case 'add':
                    $_SESSION[$_REQUEST['method']] = array_values(
                        array_unique(
                            array_merge($_SESSION[$_REQUEST['method']], [$_REQUEST['asset']])
                        )
                    );
                    break;
                case 'empty':
                    $_SESSION[$_REQUEST['method']] = [];
                    break;
                case 'remove':
                    $_SESSION[$_REQUEST['method']] = array_values(
                        array_diff($_SESSION[$_REQUEST['method']], [$_REQUEST['asset']])
                    );
                    break;
                default:
                    throw new Exception('Unrecognized ' . $_REQUEST['method']  . ' action: ' . $_REQUEST['action']);
            }
            $response->count = count($_SESSION[$_REQUEST['method']]);
            break;
        case 'html':
            ob_start();
            try {
                switch ($_REQUEST['html']) {
                    case 'attributeSelects':
                        ISLE\ViewUtility::attributeSelects($_REQUEST['attributes'] ?? []);
                        break;
                    case 'returns':
                        require 'includes/views/cart.php'; // Offcanvas
                        break;
                    default:
                        if (!preg_match('/^[A-Za-z]+$/', $_REQUEST['html'])) {
                            throw new Exception('Invalid html request: ' . $_REQUEST['html']);
                        }
                        $html_path = 'includes/views/' . $_REQUEST['html'] . '.php';
                        if (!file_exists($html_path)) {
                            throw new Exception('Html request does not exist: ' .$_REQUEST['html']);
                        }
                        try {
                            require $html_path;
                        } catch (Exception $e) {
                            throw $e;
                            throw new Exception('An error occured while handling html request for ' . $_REQUEST['html']);
                        }
                }
            } catch (Exception $e) {
                ob_end_clean();
                throw $e;
            }
            $response->html = trim(ob_get_clean());
            unset($_SESSION['post']);
            break;
        case 'export':
            if ($_SESSION['user']['role'] < ISLE\DataModels\Role::ADMINISTRATOR) {
                throw new Exception('You are not authorized to perform this action.');
            }
            $filename = $_REQUEST['data'];
            switch ($_REQUEST['data']) {
                case 'sql':
                    $data = gzencode(ISLE\Service::export());
                    break;
                case 'uploads':
                    $file = tempnam(sys_get_temp_dir(), 'isle');
                    rename($file, $file . '.tar');
                    $file .= '.tar';
                    try {
                        $phar = new PharData($file, FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS, null, Phar::TAR);
                        $phar->buildFromDirectory(ISLE\Settings::get('uploads_path'));
                        $phar->compress(Phar::GZ);
                    } catch (Exception $e) {
                        unlink($file);
                        $file .= '.gz';
                        unlink($file);
                        throw $e;
                    }
                    unlink($file);
                    $file .= '.gz';
                    $data = file_get_contents($file);
                    unlink($file);
                    $filename .= '.tar';
                    break;
                default:
                    throw new Exception('Unrecognized export: ' . $_REQUEST['data']);
            }
            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="isle.' . $filename . '.gz"');
            exit($data);
        case 'import':
            if ($_SESSION['user']['role'] < ISLE\DataModels\Role::ADMINISTRATOR) {
                throw new Exception('You are not authorized to perform this action.');
            }
            if (!isset($_FILES) || !isset($_FILES['file'])) {
                throw new Exception('Import failed.  No file supplied.');
            }
            if ($_FILES['file']['error'] ?? false) {
                throw new Exception($errors[$file['error']]);
            }
            switch ($_REQUEST['data']) {
                case 'sql':
                    $file = file_get_contents($_FILES['file']['tmp_name']);
                    $data = gzdecode($file);
                    if ($data === false) {
                        $file = $data;
                    }
                    ISLE\Service::executeStatement($data);
                    break;
                case 'uploads':
                    $file = tempnam(sys_get_temp_dir(), 'isle');
                    try {
                        rename($file, $file . '.tar.gz');
                        $file .= '.tar.gz';
                        move_uploaded_file($_FILES['file']['tmp_name'], $file);
                        $phar = new PharData($file);
                        $phar->decompress();
                        $file = substr($file, 0, -3);
                        $phar->extractTo(ISLE\Settings::get('uploads_path'), null, true);
                    } catch (Exception $e) {
                        unlink($file);
                        throw $e;
                    }
                    unlink($file);
                    break;
                default:
                    throw new Exception('Unrecogized import: ' . $_REQUEST['data']);
            }
            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Import successful.';
            break;
        case 'upload':
            $response->hash = [];
            foreach ($_FILES as $file) {
                if ($file['error'] ?? false) {
                    throw new Exception($errors[$file['error']]);
                }
                $response->hash[] = ISLE\Service::addUpload($file);
            }
            break;
        default:
            throw new Exception('Unrecognized method: ' . $_REQUEST['method']);
    }
} catch (Exception $e) {
    $response->error = $e->getMessage();
}
header('Content-type: text/javascript');
exit(json_encode($response));
