<?php

/**
 * This provides data services to the ISLE web application
 */

namespace NASA\ISLE;

class Service extends \Bggardner\StaticTools\PDO\PDO
{
    use \Bggardner\StaticTools\PDO\MySQL\Traits\EnumTrait;
    use \Bggardner\StaticTools\PDO\MySQL\Traits\ExportTrait;
    use \Bggardner\StaticTools\PDO\MySQL\Traits\TreeTrait;

    protected const TABLES = [
        'roles',
        'transaction_types',
        'users',
        'categories',
        'locations',
        'manufacturers',
        'uploads',
        'models',
        'model_attachments',
        'model_categories',
        'assets',
        'asset_attachments',
        'transactions',
        'attributes',
        'model_attributes',
        'asset_attributes',
        'sessions'
    ];


    public static $options = [
        \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
        \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION
    ];

    public static string $table_prefix = '';
    public static string $table_options = 'ENGINE InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci';
    protected static bool $install_verified = false;
    protected static array $user_data = [];

    public static function authenticate()
    {
        $user = Settings::get('hooks')['authentication']();
        if (Settings::get('hooks')['authentication'] != __CLASS__ . '::userAuthenticator') {
            static::execute('
      UPDATE `' . static::$table_prefix . 'users`
      SET `name` = ?, `email` = ?
      WHERE `id` = ?',
                [
                    ['value' => $user->name, 'type' => \PDO::PARAM_STR],
                    ['value' => $user->email, 'type' => \PDO::PARAM_STR],
                    ['value' => $user->id, 'type' => \PDO::PARAM_INT]
                ]
            );
        }
        static::setUser($user);
    }

    public static function authenticateUser($email, $password)
    {
        $user = static::execute(
            'SELECT * FROM `' . static::$table_prefix . 'users` WHERE LOWER(`email`) = LOWER(TRIM(?))',
            [
                [
                    'value' => $email,
                    'type' => \PDO::PARAM_STR
                ]
            ]
        )->fetch();
        if (!$user || !password_verify($password, $user['hash'])) {
            throw new \Exception('Authentication failed!');
        }
        return DataModels\User::from(array_diff($user, ['hash' => null]));
    }

    public static function exportTables(): string
    {
        return static::export(
            array_map(
                function($table) {
                    return static::$table_prefix . $table;
                },
                static::TABLES
            )
        );
    }

    public static function getUser($id = null) {
        if (is_null($id)) {
            if (isset($_SESSION['user'])) {
                return unserialize($_SESSION['user']);
            }
        } else {
            $user = static::execute('
  SELECT
    `name`,
    `email`,
    `role`,
    NULL AS `password`,
    `id`
  FROM ` ' . static::$table_prefix . 'users`
  WHERE `id` = ?
                ',
                [['value' => $id, 'type' => \PDO::PARAM_INT]]
            )->fetch();
            if ($user) {
                return DataModels\User::from($user);
            }
        }
        return new DataModels\User('', '', DataModels\Role::DOES_NOT_EXIST);
    }

    public static function setUser(DataModels\User $user) {
        $_SESSION['user'] = serialize($user);
    }

    public static function getUserData(string $key, int|null $id = null): mixed
    {
        if (array_key_exists($key, static::$user_data)) {
            return static::$user_data[$key];
        }
        static::$user_data[$key] = json_decode(
            static::execute('
  SELECT `data`->>"$.' . $key . '"
  FROM `' . static::$table_prefix . 'users`
  WHERE `id` = ?
                ',
                [['value' => $id ?? static::getUser()->id, 'type' => \PDO::PARAM_INT]]
            )->fetchColumn(),
            false
        );
        return static::$user_data[$key];
    }

    public static function setUserData(string $key, mixed $value, int|null $id = null): void
    {
        static::execute('
  UPDATE `' . static::$table_prefix . 'users`
  SET `data` = JSON_SET(`data`, "$.' . $key . '", ?)
  WHERE `id` = ?
            ',
            [
               ['value' => json_encode($value), 'type' => \PDO::PARAM_STR],
               ['value' => $id ?? static::getUser()->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        static::$user_data[$key] = $value;
    }

    public static function userAuthenticator()
    {
        if (!isset($_GET['login']) || !isset($_POST['email']) || !isset($_POST['password'])) {
           require __DIR__ . '/../views/header.php';
           require __DIR__ . '/../views/login.php';
           require __DIR__ . '/../views/footer.php';
           exit;
        }
        return static::authenticateUser($_POST['email'], $_POST['password']);
    }

    public static function install()
    {
        static::connect(
            $_POST['pdo_dsn'],
            $_POST['pdo_username'],
            $_POST['pdo_password'],
            static::$options
        );
        static::$table_prefix = $_POST['table_prefix'];

        $thumbs_dir = $_POST['uploads_path'] . '/images/thumbs';
        if (!file_exists($thumbs_dir)) {
            if (!mkdir($thumbs_dir, 0775, true)) {
                throw new \Exception('Failed to create uploads directory');
            }
        }

        file_put_contents(Settings::FILE, "<?php

return [
    'brand' => '" . str_replace('src="' . Settings::get('web_root'), 'src="' . rtrim($_POST['web_root'], '/'), Settings::get('brand')) . "',
    'pdo_dsn' => '" . $_POST['pdo_dsn'] . "',
    'pdo_username' => '" . $_POST['pdo_username'] . "',
    'pdo_password' => '" . $_POST['pdo_password'] . "',
    'table_prefix' => '" . $_POST['table_prefix'] . "',
    'uploads_path' => '" . $_POST['uploads_path'] . "',
    'web_root' => '" . rtrim($_POST['web_root'], '/') . "'
];
"
        );
        chmod(Settings::FILE, 0664);

        static::createTables();
    }

    protected static function createTables()
    {
        $table_prefix = static::$table_prefix;
        $table_options = static::$table_options;

        /** Enums do not particularly need to be stored in the database, but
         *  doing so ensures data integrity through the use of foreign keys.
         */
        static::addEnum(DataModels\Role::class, 'roles', $table_options);
        $role_column_type = static::query('
  SELECT `column_type`
  FROM `information_schema`.`columns`
  WHERE
    `table_name` = "' . $table_prefix . 'roles"
    AND `table_schema` = DATABASE()
    AND `column_name` = "value"
        ')->fetchColumn();

        static::addEnum(DataModels\TransactionType::class, 'transaction_types', $table_options);
        $transaction_type_column_type = static::query('
  SELECT `column_type`
  FROM `information_schema`.`columns`
  WHERE
    `table_name` = "' . $table_prefix . 'transaction_types"
    AND `table_schema` = DATABASE()
    AND `column_name` = "value"
        ')->fetchColumn();

        static::addTree(static::$table_prefix . 'categories', 'Categories', static::$table_options);
        static::addTree(static::$table_prefix . 'locations', 'Locations', static::$table_options);

        static::exec('
  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'users` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `hash` VARCHAR(255) NOT NULL,
    `role` ' . $role_column_type . ' NOT NULL,
    `data` JSON NOT NULL,
    FOREIGN KEY (`role`)
      REFERENCES `' . $table_prefix . 'roles` (`value`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'manufacturers` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'uploads` (
    `hash` VARCHAR(255) NOT NULL PRIMARY KEY,
    `image` TINYINT(1)
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'models` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `description` VARCHAR(255) NOT NULL,
    `manufacturer` INT UNSIGNED NOT NULL,
    `model` VARCHAR(255) NOT NULL,
    `series` VARCHAR(255),
    `url` VARCHAR(255),
    `image` VARCHAR(255),
    UNIQUE KEY (
      `manufacturer`,
      `model`
    ),
    FOREIGN KEY (`manufacturer`)
      REFERENCES `' . $table_prefix . 'manufacturers` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`image`)
      REFERENCES `' . $table_prefix . 'uploads` (`hash`)
      ON DELETE SET NULL
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'model_categories` (
    `model` INT UNSIGNED NOT NULL,
    `category` INT UNSIGNED NOT NULL,
    UNIQUE KEY (
      `model`,
      `category`
    ),
    FOREIGN KEY (`model`)
      REFERENCES `' . $table_prefix. 'models` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`category`)
      REFERENCES `' . $table_prefix . 'categories` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'model_attachments` (
    `model` INT UNSIGNED NOT NULL,
    `attachment` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    UNIQUE KEY (
      `model`,
      `attachment`
    ),
    FOREIGN KEY (`model`)
      REFERENCES `' . $table_prefix. 'models` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`attachment`)
      REFERENCES `' . $table_prefix . 'uploads` (`hash`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'assets` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `model` INT UNSIGNED NOT NULL,
    `location` INT UNSIGNED NOT NULL,
    `serial` VARCHAR(255) NOT NULL,
    UNIQUE KEY (
      `model`,
      `serial`
    ),
    FOREIGN KEY (`model`)
      REFERENCES `' . $table_prefix . 'models` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`location`)
      REFERENCES `' . $table_prefix . 'locations` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'asset_attachments` (
    `asset` INT UNSIGNED NOT NULL,
    `attachment` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    UNIQUE KEY (
      `asset`,
      `attachment`
    ),
    FOREIGN KEY (`asset`)
      REFERENCES `' . $table_prefix. 'assets` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`attachment`)
      REFERENCES `' . $table_prefix . 'uploads` (`hash`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'transactions` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `type` ' . $transaction_type_column_type . ' NOT NULL,
    `user` INT UNSIGNED NOT NULL,
    `asset` INT UNSIGNED NOT NULL,
    `location` INT UNSIGNED NOT NULL,
    `returning` DATE NULL,
    `notes` VARCHAR(255),
    `ts` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`type`)
      REFERENCES `' . $table_prefix . 'transaction_types` (`value`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`user`)
      REFERENCES `' . $table_prefix . 'users` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`asset`)
      REFERENCES `' . $table_prefix . 'assets` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`location`)
      REFERENCES `' . $table_prefix . 'locations` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'attributes` (
    `id` INT UNSIGNED NOT NULL PRIMARY KEY AUTO_INCREMENT,
    `name` VARCHAR(255) UNIQUE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'model_attributes` (
    `model` INT UNSIGNED NOT NULL,
    `attribute` INT UNSIGNED NOT NULL,
    `value` VARCHAR(255) NOT NULL,
    UNIQUE KEY (
      `model`,
      `attribute`,
      `value`
    ),
    FOREIGN KEY (`model`)
      REFERENCES `' . $table_prefix . 'models` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`attribute`)
      REFERENCES `' . $table_prefix . 'attributes` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';

  CREATE TABLE IF NOT EXISTS `' . $table_prefix . 'asset_attributes` (
    `asset` INT UNSIGNED NOT NULL,
    `attribute` INT UNSIGNED NOT NULL,
    `value` VARCHAR(255) NOT NULL,
    UNIQUE KEY (
      `asset`,
      `attribute`,
      `value`
    ),
    FOREIGN KEY (`asset`)
      REFERENCES `' . $table_prefix . 'assets` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE,
    FOREIGN KEY (`attribute`)
      REFERENCES `' . $table_prefix . 'attributes` (`id`)
      ON DELETE CASCADE
      ON UPDATE CASCADE
  )
  ' . $table_options . ';
            '
        );
    }

    protected static function startSession()
    {
        $session_handler = new \Bggardner\StaticTools\PDO\MySQL\SessionHandler(
            static::$table_prefix . 'sessions'
        );
        session_set_save_handler($session_handler, true);
        session_start();
    }

    public static function uninstall()
    {
        try {
            static::exec(
                implode(
                    ";\n",
                    array_map(
                        function($table)
                        {
                            return 'DROP TABLE IF EXISTS `' . static::$table_prefix . $table . '`';
                        },
                        array_reverse(static::TABLES)
                    )
                )
            );
        } catch (\Exception $e) {}

        static::deleteFiles(Settings::get('uploads_path'));
        static::deleteFiles(Settings::FILE);
    }

    protected static function deleteFiles($path)
    {
        if (empty($path)) {
            return false;
        }
        return is_file($path) ? @unlink($path) : array_map('static::' . __FUNCTION__, glob($path . '/*')) == @rmdir($path);
    }


    public static function verifyInstall()
    {
        if (static::$install_verified) {
            return;
        }
        if (!file_exists(Settings::FILE)) {
            session_start();
            if ($_POST) {
                try {
                    static::install();
                } catch (\Exception $e) {
                    $_SESSION['message'] = [
                        'type' => 'danger',
                        'text' => 'Installation failed: ' . $e->getMessage()
                    ];
                    try {
                        static::uninstall();
                    } catch (\Exception $e) {}
                    require __DIR__ . '/../views/header.php';
                    require __DIR__ . '/../views/setup.php';
                    require __DIR__ . '/../views/footer.php';
                    exit;
                }
                session_destroy();
                static::startSession();
                $_POST['role'] = DataModels\Role::ADMINISTRATOR->value;
                static::setUser(static::addUser(DataModels\User::from($_POST)));
                $_SESSION['message']['type'] = 'success';
                $_SESSION['message']['text'] = 'Setup completed successfully';
                header('Location: ' . $_SERVER['REQUEST_URI']); // Clear POST data
                exit;
            }
            unset($_SESSION['user']);
            $_SESSION['message'] = [
                'type' => 'warning',
                'text' => 'Please complete setup to continue.'
            ];
            require __DIR__ . '/../views/header.php';
            require __DIR__ . '/../views/setup.php';
            require __DIR__ . '/../views/footer.php';
            exit;
        }

        static::connect(
            Settings::get('pdo_dsn'),
            Settings::get('pdo_username'),
            Settings::get('pdo_password'),
            static::$options
        );
        static::$table_prefix = Settings::get('table_prefix');

        static::lastInsertId(); // Call anything to make $pdo available
        static::startSession();

        // These checks are optional, except when installing a new instance
        $table_count = static::execute('
  SELECT COUNT(*)
  FROM `information_schema`.`tables`
  WHERE
    `table_name` IN (
      "' . implode('","', array_map(function($table) { return static::$table_prefix . $table; }, static::TABLES)) . '"
    ) AND
    `table_schema` = DATABASE()
        ')->fetchColumn();
        if ($table_count != count(static::TABLES)) {
            try {
                static::createTables();
            } catch (\Exception $e) {
                $_SESSION['message'] = [
                    'type' => 'danger',
                    'text' => 'Installation failed: ' . $e->getMessage()
                ];
                exit;
            }
            $_SESSION['message'] = [
                'type' => 'success',
                'text' => 'The database was successfully initialized'
            ];
        }

        $admin_exists = static::execute(
            'SELECT 1 FROM `' . static::$table_prefix . 'users` WHERE `role` = ? LIMIT 1',
            [['value' => DataModels\Role::ADMINISTRATOR->value, 'type' => \PDO::PARAM_INT]]
        )->fetchColumn();
        if (!$admin_exists) {
            if ((($_SESSION['state'] ?? null) == 'adminonly') && $_POST) {
                $_POST['role'] = DataModels\Role::ADMINISTRATOR->value;
                static::setUser(static::addUser(DataModels\User::from($_POST)));
                $_SESSION['message'] = [
                    'type' => 'success',
                    'text' => 'Administrator account successfully added'
                ];
            } else {
                $_SESSION['state'] = 'adminonly';
                $_SESSION['message'] = [
                    'type' => 'warning',
                    'text' => 'No administrator account found.'
                ];
                require __DIR__ . '/../views/header.php';
                require __DIR__ . '/../views/setup.php';
                require __DIR__ . '/../views/footer.php';
                exit;
            }
        }

        static::$install_verified = true;
    }

    /**
     * =========================================================================
     * | Node Methods                                                         |
     * =========================================================================
     */

    public static function addAsset(DataModels\Asset $asset): DataModels\Asset
    {
        static::execute('
  INSERT INTO `' . Settings::get('table_prefix') . 'assets` (
    `model`,
    `location`,
    `serial`
  )
  VALUES (?, ?, ?)',
            [
                ['value' => $asset->model, 'type' => \PDO::PARAM_INT],
                ['value' => $asset->location, 'type' => \PDO::PARAM_INT],
                ['value' => $asset->serial, 'type' => \PDO::PARAM_STR]
            ]
        );
        $asset->id = static::lastInsertId();
        static::updateAttributes('asset', $asset->id, $asset->attributes);
        static::updateAttachments('asset', $asset->id, $asset->attachments);
        return $asset;
    }

    public static function addAttribute(DataModels\Attribute $attribute): DataModels\Attribute
    {
        static::execute('
  INSERT INTO `' . static::$table_prefix . 'attributes` (`name`)
  VALUES (?)',
            [['value' => $attribute->name, 'type' => \PDO::PARAM_STR]]
        );
        $attribute->id = static::lastInsertId();
        return $attribute;
    }

    public static function addModel(DataModels\Model $model): DataModels\Model
    {
        static::execute('
  INSERT INTO `' . static::$table_prefix . 'models` (
    `description`,
    `manufacturer`,
    `model`,
    `series`,
    `url`,
    `image`
  )
  VALUES (?, ?, ?, ?, ?, NULLIF(?,""))',
            [
                ['value' => $model->description, 'type' => \PDO::PARAM_STR],
                ['value' => $model->manufacturer, 'type' => \PDO::PARAM_INT],
                ['value' => $model->model, 'type' => \PDO::PARAM_STR],
                ['value' => $model->series, 'type' => \PDO::PARAM_STR],
                ['value' => $model->url, 'type' => \PDO::PARAM_STR],
                ['value' => $model->image, 'type' => \PDO::PARAM_STR]
            ]
        );
        $model->id = static::lastInsertId();
        static::updateAttributes('model', $model->id, $model->attributes);
        static::updateAttachments('model', $model->id, $model->attachments);
        static::updateModelCategories($model->id, $model->categories);
        return $model;
    }

    public static function addCategory(DataModels\Category $node): DataModels\Category
    {
        $node->id = static::addTreeNode(static::$table_prefix . 'categories', $node->name, $node->parent);
        return $node;
    }

    public static function addLocation(DataModels\Location $node)
    {
        $node->id = static::addTreeNode(static::$table_prefix . 'locations', $node->name, $node->parent);
        return $node;
    }

    public static function addManufacturer(DataModels\Manufacturer $manufacturer): DataModels\Manufacturer
    {
        static::execute('
  INSERT INTO `' . static::$table_prefix . 'manufacturers` (`name`)
  VALUES (?)',
            [['value' => $manufacturer->name, 'type' => \PDO::PARAM_STR]]
        );
        $manufacturer->id = static::lastInsertId();
        return $manufacturer;
    }

    public static function addTransaction(DataModels\Transaction $transaction): DataModels\Transaction
    {
        $last_type = DataModels\TransactionType::from(static::execute('
  SELECT `type`
  FROM `' . static::$table_prefix . 'transactions`
  WHERE `asset` = ?
  ORDER BY `ts` DESC
  LIMIT 1',
            [['value' => $transaction->asset, 'type' => \PDO::PARAM_INT]]
        )->fetchColumn() ?? DataModels\TransactionType::NONE->value);
        if (
            $last_type == DataModels\TransactionType::CHECK_OUT &&
            $transaction->type != DataModels\TransactionType::CHECK_IN
        ) {
            throw new \Exception('Asset must be checked in first');
        }
        if (
            $last_type == DataModels\TransactionType::RESTRICT &&
            $transaction->type != DataModels\TransactionType::UNRESTRICT
           ) {
            throw new \Exception('Asset must be unrestricted first');
        }
        if ($transaction->type != DataModels\TransactionType::CHECK_OUT) {
            $transaction->location = static::execute('
  SELECT `location`
  FROM `' . static::$table_prefix . 'assets`
  WHERE `id` = ?',
                [['value' => $transaction->asset, 'type' => \PDO::PARAM_INT]]
            )->fetchColumn();
        }

        static::execute('
  INSERT INTO `' . Settings::get('table_prefix') . 'transactions`
  ( `type`, `user`, `asset`, `location`, `returning`, `notes`)
  VALUES (?, ?, ?, ?, ?, ?)',
            [
                ['value' => $transaction->type->value, 'type' => \PDO::PARAM_INT],
                ['value' => $transaction->user, 'type' => \PDO::PARAM_INT],
                ['value' => $transaction->asset, 'type' => \PDO::PARAM_INT],
                ['value' => $transaction->location, 'type' => \PDO::PARAM_INT],
                [
                    'value' => $transaction->type == DataModels\TransactionType::CHECK_OUT ?
                        $transaction->returning->format('Y-m-d') : null,
                    'type' => $transaction->type == DataModels\TransactionType::CHECK_OUT ?
                        \PDO::PARAM_STR : \PDO::PARAM_NULL
                ],
                ['value' => $transaction->notes, 'type' => \PDO::PARAM_STR],
            ]
        );
        $transaction->id = static::lastInsertId();
        return $transaction;
    }

    public static function addUpload($file)
    {
        $mime_type = mime_content_type($file['tmp_name']);
        $hash = sha1_file($file['tmp_name']);
        if (preg_match('/^image\//', $mime_type)) {
            $max_geometry = ['width' => 440, 'height' => 880]; // Max width in Edit Asset dialog
            $thumbnail_geometry = ['width' => 5 * 16, 'height' => 3 * 16]; // max-width: 3rem; max-height: 3rem;

            $filename = $hash . '.jpg';
            $images_dir = Settings::get('uploads_path') .'/images/' . substr($hash, 0, 2);
            if (!is_dir($images_dir)) {
                mkdir($images_dir, 0775, true);
            }
            $thumbnail_dir = Settings::get('uploads_path') . '/images/thumbs/' . substr($hash, 0, 2);
            if (!is_dir($thumbnail_dir)) {
                mkdir($thumbnail_dir, 0775, true);
            }
            $thumbnail_path = $thumbnail_dir . '/' . $filename;
            $image_path = $images_dir . '/' . $filename;

            $image = new \Imagick($file['tmp_name']);
            $image_geometry = $image->getImageGeometry();
            if (
                $image_geometry['width'] > $max_geometry['width']
                || $image_geometry['height'] > $max_geometry['height']
            ) {
                $width = min($image_geometry['width'], $max_geometry['width']);
                $height = min($image_geometry['height'], $max_geometry['height']);
                $image->resizeImage($width, $height, \imagick::FILTER_SINC, 1, true);
            }
            $image->writeImage($image_path);
            if (
                $image_geometry['width'] > $thumbnail_geometry['width']
                || $image_geometry['height'] > $thumbnail_geometry['height']
            ) {
                $width = min($image_geometry['width'], $thumbnail_geometry['width']);
                $height = min($image_geometry['height'], $thumbnail_geometry['height']);
                $image->resizeImage($width, $height, \imagick::FILTER_SINC, 1, true);
            }
            $image->writeImage($thumbnail_path);
            $image->clear();
            $image = 1;
        } else if (!in_array($mime_type, Settings::get('mime_types'))) {
            throw new \Exception('Files of type ' . $mime_type . ' are not allowed');
        } else {
            $image = 0;
        }
        $dir = Settings::get('uploads_path') . '/' . substr($hash, 0, 2);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $hash)) {
            throw new \Exception('Failed to save upload: ' . $file['name']);
        }
        static::execute('
  INSERT INTO `' . Settings::get('table_prefix') . 'uploads` (
    `hash`,
    `image`
  )
  VALUES (?, ?)
  ON DUPLICATE KEY UPDATE `hash` = VALUES(`hash`)',
           [
               ['value' => $hash, 'type' => \PDO::PARAM_STR],
               ['value' => $image, 'type' => \PDO::PARAM_INT]
           ]
        );
        return $hash;
    }

    public static function addUser(DataModels\User $user): DataModels\User
    {
        static::execute('
  INSERT INTO `' . static::$table_prefix . 'users` (
    `name`, `email`, `hash`, `role`, `data`
  )
  VALUES (?, ?, ?, ?, ?)',
            [
                ['value' => $user->name, 'type' => \PDO::PARAM_STR],
                ['value' => $user->email, 'type' => \PDO::PARAM_STR],
                ['value' => $user->hash, 'type' => \PDO::PARAM_STR],
                ['value' => $user->role->value, 'type' => \PDO::PARAM_INT],
                ['value' => '{"cart": [], "returns": []}', 'type' => \PDO::PARAM_STR]
            ]
        );
        $user->id = static::lastInsertId();
        return $user;
    }

    public static function deleteAsset($id)
    {
        static::updateAttachments('asset', $id, []);
        $stmt = static::execute(
            'DELETE FROM `' . Settings::get('table_prefix') . 'assets` WHERE `id` = ?',
            [['value' => $id, 'type' => \PDO::PARAM_INT]]
        );
        if ($stmt->rowCount() != 1) {
            throw new \Exception('Error deleting asset');
        }
    }

    public static function deleteAttribute($id)
    {
        $stmt = static::execute(
            'DELETE FROM `' . Settings::get('table_prefix') . 'attributes` WHERE `id` = ?',
            [['value' => $id, 'type' => \PDO::PARAM_INT]]
        );
        if ($stmt->rowCount() != 1) {
            throw new \Exception('Error deleting attribute');
        }
    }

    public static function deleteCategory(int $id): void
    {
        static::deleteTreeNode(static::$table_prefix . 'categories', $id);
    }

    public static function deleteLocation(int $id): void
    {
        static::deleteTreeNode(static::$table_prefix . 'locations', $id);
    }

    public static function deleteManufacturer(int $id): void
    {
        if (
            static::execute(
                'DELETE FROM `' . Settings::get('table_prefix') . 'manufacturers` WHERE `id` = ?',
                [['value' => $id, 'type' => \PDO::PARAM_INT]]
            )->rowCount() != 1
        ) {
            throw new \Exception('Error deleting manufacturer');
        }
    }

    public static function deleteModel(int $id): void
    {
        static::updateAttachments('model', $id, []);
        if (
            static::execute(
                'DELETE FROM `' . Settings::get('table_prefix') . 'models` WHERE `id` = ?',
                [['value' => $id, 'type' => \PDO::PARAM_INT]]
            )->rowCount() != 1
        ) {
            throw new \Exception('Error deleting asset model');
        }
    }

    protected static function deleteOrphanUploads(): void
    {
        $stmt = static::execute('
  SELECT *
  FROM `'. Settings::get('table_prefix') . 'uploads`
  WHERE
    `hash` NOT IN (
      SELECT `image` AS `hash` FROM `'. Settings::get('table_prefix') . 'models`
      UNION
      SELECT `attachment` AS `hash` FROM `' . Settings::get('table_prefix') . 'asset_attachments`
      UNION
      SELECT `attachment` AS `hash` FROM `' . Settings::get('table_prefix') . 'model_attachments`
    )
            '
        );
        while ($row = $stmt->fetch()) {
            $filename = substr($row['hash'], 0, 2) . '/' . $row['hash'];
            if ($row['image']) {
                $thumbnail = Settings::get('uploads_path') . '/images/thumbs/' . $filename . '.jpg';
                if (file_exists($thumbnail)) {
                    unlink($thumbnail);
                }
                $image = Settings::get('uploads_path') . '/images/' . $filename . '.jpg';
                if (file_exists($image)) {
                    unlink($image);
                }
            }
            $filename = Settings::get('uploads_path') . '/' . $filename;
            if (file_exists($filename)) {
                unlink($filename);
            }
        }
        static::execute('
  DELETE
  FROM `'. Settings::get('table_prefix') . 'uploads`
  WHERE
    `hash` NOT IN (
      SELECT `image` AS `hash` FROM `'. Settings::get('table_prefix') . 'models`
      UNION
      SELECT `attachment` AS `hash` FROM `' . Settings::get('table_prefix') . 'asset_attachments`
      UNION
      SELECT `attachment` AS `hash` FROM `' . Settings::get('table_prefix') . 'model_attachments`
    )
            '
        );
    }

    public static function deleteTransaction(int $id): void
    {
        $stmt = static::execute(
            'DELETE FROM `' . Settings::get('table_prefix') . 'transactions` WHERE `id` = ?',
            [['value' => $id, 'type' => \PDO::PARAM_INT]]
        );
        if ($stmt->rowCount() != 1) {
            throw new \Exception('Error deleting transaction');
        }
    }

    public static function deleteUser(int $id): void
    {
        $other_admins = static::execute(
            'SELECT COUNT(*) FROM `' . staic::table_prefix . 'users` WHERE `role` = ? AND `id` != ?',
            [
                ['value' => DataModels\Role::ADMINISTRATOR, 'type' => \PDO::PARAM_INT],
                ['value' => $id, 'type' => \PDO::PARAM_INT]
            ]
        )->fetchColumn();
        if ($other_admins == 0) {
            throw new \Exception('Cannot delete the only administrator');
        }
        if (
            static::execute(
                'DELETE FROM `' . static::$table_prefix . 'users` WHERE `id` = ?',
                [['value' => $id, 'type' => \PDO::PARAM_INT]]
            )->rowCount() != 1
        ) {
            throw new \Exception('Error deleting user');
        }
    }

    public static function editAsset(DataModels\Asset $asset): DataModels\Asset
    {
        static::execute('
  UPDATE `' . Settings::get('table_prefix') . 'assets`
  SET
    `model` = ?,
    `location` = ?,
    `serial` = ?
  WHERE `id` = ?',
            [
                ['value' => $asset->model, 'type' => \PDO::PARAM_INT],
                ['value' => $asset->location, 'type' => \PDO::PARAM_INT],
                ['value' => $asset->serial, 'type' => \PDO::PARAM_STR],
                ['value' => $asset->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        static::updateAttributes('asset', $asset->id, $asset->attributes);
        static::updateAttachments('asset', $asset->id, $asset->attachments);
        return $asset;
    }

    public static function editAttribute(DataModels\Attribute $attribute): DataModels\Attribute
    {
        static::execute(
            'UPDATE `' . Settings::get('table_prefix') . 'attributes` SET `name` = ? WHERE `id` = ?',
            [
                ['value' => $attribute->name, 'type' => \PDO::PARAM_STR],
                ['value' => $attribute->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        return $attribute;
    }

    public static function editCategory(DataModels\Category $category): DataModels\Category
    {
        static::editTreeNode(static::$table_prefix . 'categories', $category->id, $category->name, $category->parent);
        return $category;
    }

    public static function editLocation(DataModels\Location $location): DataModels\Location
    {
        static::editTreeNode(static::$table_prefix . 'locations', $location->id, $location->name, $location->parent);
        return $location;
    }

    public static function editManufacturer(DataModels\Manufacturer $manufacturer): DataModels\Manufacturer
    {
        static::execute(
            'UPDATE `' . static::$table_prefix . 'manufacturers` SET `name` = ? WHERE `id` = ?',
            [
                ['value' => $manufacturer->name, 'type' => \PDO::PARAM_STR],
                ['value' => $manufacturer->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        return $manufacturer;
    }

    public static function editModel(DataModels\Model $model): DataModels\Model
    {
        static::execute('
  UPDATE `' . static::$table_prefix . 'models`
  SET
    `description` = ?,
    `manufacturer` = ?,
    `model` = ?,
    `series` = ?,
    `url` = ?,
    `image` = ?
  WHERE `id` = ?',
            [
                ['value' => $model->description, 'type' => \PDO::PARAM_STR],
                ['value' => $model->manufacturer, 'type' => \PDO::PARAM_INT],
                ['value' => $model->model, 'type' => \PDO::PARAM_STR],
                ['value' => $model->series, 'type' => \PDO::PARAM_STR],
                ['value' => $model->url, 'type' => \PDO::PARAM_STR],
                ['value' => $model->image, 'type' => is_null($model->image) ? \PDO::PARAM_NULL : \PDO::PARAM_STR],
                ['value' => $model->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        static::updateAttributes('model', $model->id, $model->attributes);
        static::updateAttachments('model', $model->id, $model->attachments);
        static::updateModelCategories($model->id, $model->categories);
        return $model;
    }

    public static function editTransaction(DataModels\Transaction $transaction): DataModels\Transaction
    {
        static::execute('
  UPDATE `' . Settings::get('table_prefix') . 'transactions`
  SET
    `user` = ?,
    `location` = ?,
    `returning` = ?,
    `notes` = ?,
    `ts` = `ts`
  WHERE `id` = ?',
            [
                ['value' => $transaction->user, 'type' => \PDO::PARAM_INT],
                ['value' => $transaction->location, 'type' => \PDO::PARAM_INT],
                [
                    'value' => $transaction->type == DataModels\TransactionType::CHECK_OUT ?
                        $transaction->returning->format('Y-m-d') : null,
                    'type' => $transaction->type == DataModels\TransactionType::CHECK_OUT ?
                        \PDO::PARAM_STR : \PDO::PARAM_NULL
                ],
                ['value' => $transaction->notes, 'type' => \PDO::PARAM_STR],
                ['value' => $transaction->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        return $transaction;
    }

    public static function editUser(DataModels\User $user): DataModels\User
    {
        static::execute('
  UPDATE `' . static::$table_prefix . 'users`
  SET
    `name` = ?, `email` = ?, `hash` = ?, `role` = ?
  WHERE `id` = ?',
            [
                ['value' => $user->name, 'type' => \PDO::PARAM_STR],
                ['value' => $user->email, 'type' => \PDO::PARAM_STR],
                ['value' => $user->hash, 'type' => \PDO::PARAM_STR],
                ['value' => $user->role->value, 'type' => \PDO::PARAM_INT],
                ['value' => $user->id, 'type' => \PDO::PARAM_INT]
            ]
        );
        return $user;
    }

    public static function getAssetAttachments(int $id): array
    {
        return static::getNodeAttachments('asset', $id);
    }

    public static function getModelAttachments(int $id): array
    {
        return static::getNodeAttachments('model', $id);
    }

    protected static function getNodeAttachments(string $node, int $id): array
    {
        return static::execute('
  SELECT
    `uploads`.`hash`,
    `uploads`.`image`,
    `attachments`.`name`,
    "' . $node . '" AS `type`
  FROM
    `' . Settings::get('table_prefix') . $node . '_attachments` AS `attachments`
    LEFT JOIN `' . Settings::get('table_prefix') . 'uploads` AS `uploads`
      ON `attachments`.`attachment` = `uploads`.`hash`
  WHERE `attachments`.`' . $node . '` = ?',
            [['value' => $id, 'type' => \PDO::PARAM_STR]]
        )->fetchAll();
    }

    public static function getAssetAttributes(int $id): array
    {
        return static::getNodeAttributes('asset', $id);
    }

    public static function getModelAttributes(int $id): array
    {
        return static::getNodeAttributes('model', $id);
    }

    protected static function getNodeAttributes(string $node, int $id): array
    {
        return static::execute('
  SELECT
    `' . $node . '_attributes`.*,
    `attributes`.`name`
  FROM
    `' . Settings::get('table_prefix') . $node . '_attributes` AS `' . $node . '_attributes`
    LEFT JOIN `' . Settings::get('table_prefix') . 'attributes` AS `attributes`
      ON `' . $node . '_attributes`.`attribute` = `attributes`.`id`
  WHERE `' . $node . '_attributes`.`' . $node . '` = ?',
            [['value' => $id, 'type' => \PDO::PARAM_STR]]
        )->fetchAll();
    }

    protected static function updateAttachments(string $table_prefix, int $id, array $attachments): void
    {
        $table = '`' . static::$table_prefix . $table_prefix . '_attachments`';
        $values = [['value' => $id, 'type' => \PDO::PARAM_INT]];
        foreach ($attachments as $attachment) {
            $values[] = ['value' => $id, 'type' => \PDO::PARAM_INT];
            $values[] = ['value' => $attachment['hash'], 'type' => \PDO::PARAM_STR];
            $values[] = ['value' => $attachment['name'], 'type' => \PDO::PARAM_STR];
        }

        $stmt = static::execute('
  LOCK TABLES ' . $table . ' WRITE;
  DELETE FROM ' . $table . ' WHERE `' . $table_prefix . '` = ?;
  ' . (count($attachments) ? 'INSERT INTO ' . $table . ' (`' . $table_prefix . '`, `attachment`, `name`)
  VALUES
    ' . implode(",\n", array_fill(0, count($attachments), '(?, ?, ?)')) . ';' : '') . '
  UNLOCK TABLES;',
            $values
        );
        $stmt->closeCursor(); // Otherwise unbuffered query error
        static::deleteOrphanUploads();
    }

    protected static function updateAttributes(string $table_prefix, int $id, array $attributes): void
    {
        $table = '`' . static::$table_prefix . $table_prefix . '_attributes`';

        $values = [['value' => $id, 'type' => \PDO::PARAM_INT]];
        foreach ($attributes as $attribute => $value) {
            $values[] = ['value' => $id, 'type' => \PDO::PARAM_INT];
            $values[] = ['value' => $attribute, 'type' => \PDO::PARAM_INT];
            $values[] = ['value' => $value, 'type' => \PDO::PARAM_STR];
        }

        $stmt = static::execute('
  LOCK TABLES ' . $table . ' WRITE;
  DELETE FROM ' . $table . ' WHERE `' . $table_prefix . '` = ?;
  ' . (count($attributes) ? 'INSERT INTO ' . $table . ' (`' . $table_prefix . '`, `attribute`, `value`)
  VALUES
    ' . implode(",\n", array_fill(0, count($attributes), '(?, ?, ?)')) . ';' : '') . '
  UNLOCK TABLES;',
            $values
        );
        $stmt->closeCursor(); // Otherwise unbuffered query error
    }

    protected static function updateModelCategories(int $model_id, array $categories): void
    {
        $table = '`' . static::$table_prefix . 'model_categories`';

        // Do not add parents if children are included
        if (count($categories) > 1) {
            $nodes = static::execute('
  SELECT *
  FROM `' . Settings::get('table_prefix') . 'categories`
  WHERE `id` IN (' . implode(', ', array_fill(0, count($categories), '?')) . ')',
                array_map(function($id) { return ['value' => $id, 'type' => \PDO::PARAM_INT]; }, $categories)
            )->fetchAll();
            foreach ($nodes as $node) {
                foreach ($nodes as $parent) {
                    if ($node['left'] > $parent['left'] && $node['left'] < $parent['right']) {
                        $categories = array_diff($categories, [$parent['id']]);
                    }
                }
            }
        }

        $values = [['value' => $model_id, 'type' => \PDO::PARAM_INT]];
        foreach ($categories as $category) {
            $values[] = ['value' => $model_id, 'type' => \PDO::PARAM_INT];
            $values[] = ['value' => $category, 'type' => \PDO::PARAM_INT];
        }

        $stmt = static::execute('
  LOCK TABLES ' . $table . ' WRITE;
  DELETE FROM ' . $table . ' WHERE `model` = ?;
  ' . (count($categories) ? 'INSERT INTO ' . $table . ' (`model`, `category`)
  VALUES
    ' . implode(",\n", array_fill(0, count($categories), '(?, ?)')) . ';' : '') . '
  UNLOCK TABLES;',
            $values
        );
    }

}
