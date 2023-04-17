<?php

namespace NASA\ISLE;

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
            $web_root = rtrim(strtok($_SERVER['REQUEST_URI'] ?? '', '?'), '/'); // For initial setup only
            static::$settings = [
                'autocomplete_limit' => 10,
                'bs_css' => '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">',
                'bs_icons' => '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1/font/bootstrap-icons.css" crossorigin="anonymous">',
                'bs_js' => '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>',
                'brand' => '<img class="me-2" src="' . $web_root . '/isle.svg"><h3 class="mb-0 me-2">ISLE</h3>',
                'footer' => [
                    'center' => '<a href="https://github.com/nasa/isle/issues" target="_blank" class="btn link-secondary p-0">Got Feedback?</a>',
                    'end' => '<a href="https://github.com/nasa/isle/wiki" target="_blank" class="btn link-secondary p-0">Help<i class="bi-question-circle ms-2"></i></a>',
                    'start' => '<a href="https://github.com/nasa/isle" target="_blank" class="btn link-secondary p-0">ISLE ' . static::version() . '</a>'
                ],
                'hooks' => [
                    'authentication' => 'NASA\ISLE\Service::userAuthenticator',
                    'menu' => function() {},
                    'page_end' => function() {},
                    'page_start' => function() {},
                    'transact' => function($ids) {}
                ],
                'mime_types' => ['application/pdf'],
                'pagination' => [
                    'results_per_page' => 50,
                    'pages_to_display' => 10
                ],
                'results_per_page' => 50,
                'short_urls' => false,
                'table_prefix' => '',
                'title' => 'ISLE',
                'uploads_path' => $_SERVER['DOCUMENT_ROOT'] . $web_root . '/uploads',
                'web_root' => $web_root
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
            try {
                $head = file_get_contents($git_path . '/HEAD');
                if (preg_match('/ref: (.*)$/', $head, $matches)) {
                    $commit_hash = file_get_contents($git_path . '/' . $matches[1]);
                    $commit_string = '.dev-' . substr($commit_hash, 0, 6);
                }
            } catch (\Exception $e) {}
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
