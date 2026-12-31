<?php

// Bridge entry point for Vercel serverless PHP runtime
if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL') || getenv('LAMBDA_TASK_ROOT')) {
    $tmpDirs = [
        '/tmp/bootstrap/cache',
        '/tmp/storage/app/public',
        '/tmp/storage/app/private',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
    ];

    foreach ($tmpDirs as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    $cacheEnvDefaults = [
        'APP_CONFIG_CACHE' => '/tmp/bootstrap/cache/config.php',
        'APP_EVENTS_CACHE' => '/tmp/bootstrap/cache/events.php',
        'APP_PACKAGES_CACHE' => '/tmp/bootstrap/cache/packages.php',
        'APP_ROUTES_CACHE' => '/tmp/bootstrap/cache/routes-v7.php',
        'APP_SERVICES_CACHE' => '/tmp/bootstrap/cache/services.php',
        'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    ];

    foreach ($cacheEnvDefaults as $key => $value) {
        if (empty($_ENV[$key]) && empty($_SERVER[$key]) && getenv($key) === false) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

require __DIR__ . '/../public/index.php';
