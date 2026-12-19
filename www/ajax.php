<?php

namespace NASA\ISLE;

$upload_errors = [
    UPLOAD_ERR_OK => 'There is no error, the file uploaded with success',
    UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
    UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
    UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
    UPLOAD_ERR_NO_FILE => 'No file was uploaded',
    UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder',
    UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
    UPLOAD_ERR_EXTENSION => 'A PHP extension stopped the file upload.',
];

header('Content-type: text/javascript');

$response = new \stdClass();

try {
    require __DIR__ . '/includes/config.php';
    $method = $_REQUEST['method'] ?? '(none provided)';

    switch ($method) {
        case 'autocomplete':
            if (!isset($_REQUEST['field']) || !isset($_REQUEST['term'])) {
                throw new \Exception('Autocomplete field and term are required');
            }

            switch ($_REQUEST['field']) {
                case 'attributes':
                    $query = '
  SELECT
    `id` AS `value`,
    `name` AS `label`
  FROM `' . Settings::get('table_prefix') . 'attributes`
  WHERE
    `name` LIKE ?
    OR `name` LIKE ?';
                    break;
                case 'models':
                    $query = '
  SELECT DISTINCT
    `models`.`id` AS `value`,
    CONCAT(
      `manufacturers`.`name`,
      " ",
      IF(ISNULL(`models`.`series`), "", CONCAT(`models`.`series`, " ")),
      `models`.`model`,
      " ",
      `models`.`description`
    ) AS `label`
  FROM
    `' . Settings::get('table_prefix') . 'models` AS `models`
    LEFT JOIN `' . Settings::get('table_prefix') . 'manufacturers` AS `manufacturers`
      ON `models`.`manufacturer` = `manufacturers`.`id`
  WHERE
    `manufacturers`.`name` LIKE ?
    OR `manufacturers`.`name` LIKE ?
    OR `models`.`model` LIKE ?
    OR `models`.`model` LIKE ?
    OR `models`.`series` LIKE ?
    OR `models`.`series` LIKE ?
    OR `models`.`description` LIKE ?
    OR `models`.`description` LIKE ?';
                    break;
                case 'manufacturers':
                    $query = '
  SELECT
    `id` AS `value`,
    `name` AS `label`
  FROM `' . Settings::get('table_prefix') . $_REQUEST['field'] . '`
  WHERE
    `name` LIKE ?
    OR `name` LIKE ?';
                    break;
                case 'categories':
                case 'locations':
                    $query = '
  SELECT
    `nodes`.`id` AS `value`,
    GROUP_CONCAT(`parents`.`name` ORDER BY `parents`.`left` ASC SEPARATOR " &gt; ") AS `label`
  FROM
    `' . Settings::get('table_prefix') . $_REQUEST['field'] . '` AS `nodes`
    CROSS JOIN `' . Settings::get('table_prefix') . $_REQUEST['field'] . '` AS `parents`
  WHERE
    `nodes`.`left` BETWEEN `parents`.`left` AND `parents`.`right`
    AND `parents`.`id` != 1
    AND (
      `nodes`.`name` LIKE ?
      OR `nodes`.`name` LIKE ?
    )
  GROUP BY `nodes`.`id`';
                    break;
                case 'users':
                    $query = '
  SELECT
    `id` AS `value`,
    CONCAT(`name`, " &lt;", `email`, "&gt;") AS `label`
  FROM `' . Settings::get('table_prefix') . 'users`
  WHERE
    `name` LIKE ?
    OR `name` LIKE ?';
                    break;
                default:
                    throw new \Exception('Autocomplete not available for ' . $_REQUEST['field']);
            }

            $params = [];
            for ($i = 0; $i < substr_count($query, '?') / 2; $i++) {
                $params[] = ['value' => $_REQUEST['term'] . '%', 'type' => \PDO::PARAM_STR];
                $params[] = ['value' => '% ' . $_REQUEST['term'] . '%', 'type' => \PDO::PARAM_STR];
            }

            $stmt = Service::execute(
                $query . ' ORDER BY `label` LIMIT ' . Settings::get('autocomplete_limit'),
                $params
            );

            $response->results = $stmt->fetchAll();
            $response->term = $_REQUEST['term'];
            break;
        case 'cart':
        case 'returns':
            switch ($_REQUEST['action']) {
                case 'add':
                    Service::setUserData(
                        $method,
                        array_values(
                            array_unique(
                                array_merge(Service::getUserData($method), [$_REQUEST['asset']])
                            )
                        )
                    );
                    break;
                case 'empty':
                    Service::setUserData($method, []);
                    break;
                case 'remove':
                    Service::setUserData(
                        $method,
                        array_values(
                            array_diff(Service::getUserData($method), [$_REQUEST['asset']])
                        )
                    );
                    break;
                default:
                    throw new \Exception('Unrecognized ' . $_REQUEST[$method]  . ' action: ' . $_REQUEST['action']);
            }

            $response->count = count(Service::getUserData($method));
            break;
        case 'html':
            ob_start();
            try {
                switch ($_REQUEST['html']) {
                    case 'returns':
                        require 'includes/views/cart.php'; // Offcanvas
                        break;
                    default:
                        if (!preg_match('/^[A-Za-z\/]+$/', $_REQUEST['html'])) {
                            throw new \Exception('Invalid html request: ' . $_REQUEST['html']);
                        }
                        $html_path = 'includes/views/' . $_REQUEST['html'] . '.php';
                        if (!file_exists($html_path)) {
                            throw new \Exception('Html request does not exist: ' .$_REQUEST['html']);
                        }
                        try {
                            require $html_path;
                        } catch (\Exception $e) {
                            throw $e;
                            throw new \Exception('An error occured while handling html request for ' . $_REQUEST['html']);
                        }
                }
            } catch (\Exception $e) {
                ob_end_clean();
                throw $e;
            }
            $response->html = trim(ob_get_clean());
            unset($_SESSION['post']);
            break;
        case 'export':
            if (Service::getUser()->role !=DataModels\Role::ADMINISTRATOR) {
                throw new \Exception('You are not authorized to perform this action.');
            }
            $filename = $_REQUEST['data'];

            switch ($_REQUEST['data']) {
                case 'sql':
                    $data = gzencode(Service::exportTables());
                    break;
                case 'uploads':
                    // Create a unique file
                    $file = tempnam(sys_get_temp_dir(), 'isle');
                    if ($file === false) {
                        throw new \Exception('Unable to create temporary file');
                    }
                    /** This throws 'internal corruption of phar (truncated entry)'
                     *
                     *  if(!rename($file, $file . '.tar')) {
                            throw new \Exception('Unable to rename temporary file');
                     *  }
                     *  $file .= '.tar';
                     */
                    try {
                        $phar = new \PharData($file . '.tar', \FilesystemIterator::SKIP_DOTS | \FilesystemIterator::UNIX_PATHS, null, \Phar::TAR);
                        $phar->buildFromDirectory(Settings::get('uploads_path'));
                        $phar->compress(\Phar::GZ);
                    } catch (\Exception $e) {
                        /** Delete unused temporary file */
                        @unlink($file);

                        /** Delete archive */
                        @unlink($file . '.tar');

                        /** Delete compressed archive */
                        @unlink($file . '.tar.gz');
                        throw $e;
                    }
                    @unlink($file);
                    @unlink($file . '.tar');
                    $data = file_get_contents($file . '.tar.gz');
                    @unlink($file);
                    $filename .= '.tar';
                    break;
                default:
                    throw new \Exception('Unrecognized export: ' . $_REQUEST['data']);
            }

            header('Content-Type: application/gzip');
            header('Content-Disposition: attachment; filename="isle.' . $filename . '.gz"');
            exit($data);
        case 'import':
            if (Service::getUser()->role != DataModels\Role::ADMINISTRATOR) {
                throw new \Exception('You are not authorized to perform this action.');
            }

            if (!isset($_FILES) || !isset($_FILES['file'])) {
                throw new \Exception('Import failed.  No file supplied.');
            }

            if ($_FILES['file']['error'] ?? false) {
                throw new \Exception($upload_errors[$file['error']]);
            }

            switch ($_REQUEST['data']) {
                case 'sql':
                    $file = file_get_contents($_FILES['file']['tmp_name']);
                    $data = gzdecode($file);
                    if ($data === false) {
                        $file = $data;
                    }
                    Service::execute($data);
                    break;
                case 'uploads':
                    $file = tempnam(sys_get_temp_dir(), 'isle');
                    try {
                        rename($file, $file . '.tar.gz');
                        $file .= '.tar.gz';
                        move_uploaded_file($_FILES['file']['tmp_name'], $file);
                        $phar = new \PharData($file);
                        $phar->decompress();
                        $file = substr($file, 0, -3);
                        $phar->extractTo(Settings::get('uploads_path'), null, true);
                    } catch (\Exception $e) {
                        unlink($file);
                        throw $e;
                    }
                    unlink($file);
                    break;
                default:
                    throw new \Exception('Unrecogized import: ' . $_REQUEST['data']);
            }

            $_SESSION['message']['type'] = 'success';
            $_SESSION['message']['text'] = 'Import successful.';
            break;
        case 'upload':
            $response->hash = [];
            foreach ($_FILES as $file) {
                if ($file['error'] ?? false) {
                    throw new \Exception($upload_errors[$file['error']]);
                }
                $response->hash[] = Service::addUpload($file);
            }
            break;
        case 'data':
                Service::setUserData($_REQUEST['key'], $_REQUEST['value']);
            break;
        default:
            throw new \Exception('Unrecognized method: ' . $method);
    }
} catch (\Exception $e) {
    if ($e->getCode() == 401) {
        http_response_code(401);
    }
    $response->error = $e->getMessage();
}
exit(json_encode($response));
