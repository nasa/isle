<?php

@include_once __DIR__ . '/../../vendor/autoload.php'; // Use composer autoload, if available

spl_autoload_register(function($class) {
    $class_map = [
        'Bggardner\\StaticTools\\' => [__DIR__, '..', '..', 'vendor', 'bggardner', 'static-tools', 'src'],
        'NASA\\ISLE\\' => [__DIR__, 'classes']
    ];
    foreach ($class_map as $namespace => $path) {
        if (str_starts_with($class, $namespace)) {
            include implode(
                DIRECTORY_SEPARATOR,
                array_merge(
                    $path,
                     explode('\\', substr($class, strlen($namespace)))
                )
            ) . '.php';
            return;
        }
    }
});
