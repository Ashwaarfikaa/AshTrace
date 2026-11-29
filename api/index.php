<?php

// Vercel Serverless Function Bridge for Laravel

// Prepare writable serverless directories in /tmp
$tmpDirs = [
    '/tmp/storage/app/private',
    '/tmp/storage/app/public',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Laravel runtime defaults for Vercel. Values provided by the Vercel project
// (vercel.json or dashboard) always win; these are fallbacks so the demo keeps
// working even when no environment variables are configured.
$defaultEnv = [
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_CONFIG_CACHE' => '/tmp/config.php',
    'APP_EVENTS_CACHE' => '/tmp/events.php',
    'APP_PACKAGES_CACHE' => '/tmp/packages.php',
    'APP_ROUTES_CACHE' => '/tmp/routes.php',
    'APP_SERVICES_CACHE' => '/tmp/services.php',
    'VIEW_COMPILED_PATH' => '/tmp/storage/framework/views',
    'CACHE_STORE' => 'array',
    'SESSION_DRIVER' => 'cookie',
    'LOG_CHANNEL' => 'stderr',
    'TRUSTED_PROXIES' => '*',
];

foreach ($defaultEnv as $key => $value) {
    if (getenv($key) !== false && getenv($key) !== '') {
        continue;
    }

    putenv($key . '=' . $value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

// Database configuration for Vercel:
// If DB_HOST is provided, use the remote MySQL database (e.g. TiDB, Supabase, Aiven, Railway).
// Otherwise, fallback to the pre-seeded SQLite database copied to /tmp/database.sqlite.
$dbConnection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? null);
$dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? null);

if ($dbConnection === 'sqlite' || empty($dbHost)) {
    $seededDb = __DIR__ . '/../database/seed_demo.sqlite';
    $targetDb = '/tmp/database.sqlite';

    if (!file_exists($targetDb)) {
        if (file_exists($seededDb)) {
            copy($seededDb, $targetDb);
        } else {
            touch($targetDb);
        }
    }

    putenv('DB_CONNECTION=sqlite');
    putenv('DB_DATABASE=' . $targetDb);
    $_ENV['DB_CONNECTION'] = 'sqlite';
    $_ENV['DB_DATABASE'] = $targetDb;
    $_SERVER['DB_CONNECTION'] = 'sqlite';
    $_SERVER['DB_DATABASE'] = $targetDb;
}

// Ensure VERCEL indicator is set so bootstrap knows to use /tmp/storage
putenv('VERCEL=1');
$_ENV['VERCEL'] = '1';
$_SERVER['VERCEL'] = '1';

// Laravel refuses to boot without an encryption key (HTTP 500:
// "No application encryption key has been specified."). Use the key set in
// Vercel Project Settings when available, otherwise fall back to a demo key so
// the pre-seeded demo deployment works out of the box. Set a private APP_KEY
// in the dashboard before using this app with real data.
if (!getenv('APP_KEY') && empty($_ENV['APP_KEY']) && empty($_SERVER['APP_KEY'])) {
    $demoAppKey = 'base64:cJPbl0Ybb1sNMSQG4zYpoOREjJEAXojMU0O9HngLvh0=';

    putenv('APP_KEY=' . $demoAppKey);
    $_ENV['APP_KEY'] = $demoAppKey;
    $_SERVER['APP_KEY'] = $demoAppKey;
}

// Forward the request to the Laravel HTTP kernel. `public/index.php` is left
// out of the Vercel upload (see `.vercelignore`): Vercel treats it as the
// directory index for "/" and would serve the raw PHP source as a download
// instead of running the app, so the bootstrap is inlined here.
define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = __DIR__ . '/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__ . '/../vendor/autoload.php';

/** @var \Illuminate\Foundation\Application $app */
$app = require_once __DIR__ . '/../bootstrap/app.php';

$app->handleRequest(\Illuminate\Http\Request::capture());
