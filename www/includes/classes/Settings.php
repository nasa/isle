<?php

namespace ISLE;

class Settings
{
    public const FILE = __DIR__ . '/../settings.php';
    public const MAJOR_VERSION = 2;
    public const MINOR_VERSION = 0;
    public const PATCH_VERSION = 0;

    protected static $settings;

    public static function get($key = NULL)
    {
        // Load from file once
        if (!is_array(static::$settings)) {
            // Default values
            $web_root = rtrim(strtok($_SERVER['REQUEST_URI'], '?'), '/');
            static::$settings = [
                'autocomplete_limit' => 10,
                'bs_css' => '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-1BmE4kWBq78iYhFldvKuhfTAU6auU8tT94WrHftjDbrCEXSU1oBoqyl2QvZ6jIW3" crossorigin="anonymous">',
                'bs_icons' => '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.6.0/font/bootstrap-icons.css" integrity="sha256-xI9svxPNgINGMuNc6T4pgY5QN385llAJtoyzuf3rcbI=" crossorigin="anonymous">',
                'bs_js' => '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-ka7Sk0Gln4gmtz2MlQnikT1wXgYsOg+OMhuP+IlRH9sENBO0LRn5q+8nbTov4+1p" crossorigin="anonymous"></script>',
                'footer' => [
                    'center' => '<a href="https://github.com/nasa/isle/issues" target="_blank" class="btn link-secondary p-0">Got Feedback?</a>',
                    'end' => '<a href="https://github.com/nasa/isle/wiki" target="_blank" class="btn link-secondary p-0">Help<i class="bi-question-circle ms-2"></i></a>',
                    'start' => '<a href="https://github.com/nasa/isle" target="_blank" class="btn link-secondary p-0">ISLE ' . static::version() . '</a>'
                ],
                'hooks' => [
                    'authentication' => 'ISLE\Service::userAuthenticator',
                    'menu' => function() {},
                    'page_end' => function() {},
                    'page_start' => function() {},
                    'transact' => function($ids) {}
                ],
                'logo' => $web_root . '/isle.svg',
                'mime_types' => ['application/pdf'],
                'results_per_page' => 50,
                'short_urls' => false,
                'table_prefix' => '',
                'title' => 'ISLE',
                'uploads_path' => $_SERVER['DOCUMENT_ROOT'] . $web_root . '/uploads',
                'web_root' => $web_root // For inital setup only
            ];
            if (file_exists(static::FILE)) {
                static::$settings = array_replace_recursive(
                    static::$settings,
                    require_once static::FILE
                );
            }
        }
        if (!is_null($key)) {
            return static::$settings[$key] ?? null;
        }
        return static::$settings;
    }

    public static function version()
    {
        $git_path = realpath(__DIR__ . '/../../../.git');
        if ($git_path) {
            $head = file_get_contents($git_path . '/HEAD');
            if (preg_match('/ref: (.*)$/', $head, $matches)) {
                $commit_hash = file_get_contents($git_path . '/' . $matches[1]);
                $commit_string = '.dev-' . substr($commit_hash, 0, 6);
            }
        }

        return sprintf(
            'v%s.%s.%s%s',
            static::MAJOR_VERSION,
            static::MINOR_VERSION,
            static::PATCH_VERSION,
            $commit_string ?? ''
        );
    }
}
