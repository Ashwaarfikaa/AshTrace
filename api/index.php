<?php

// Vercel Serverless Function Bridge for Laravel 12

// Prepare writable serverless directories in /tmp
$tmpDirs = [
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
];

foreach ($tmpDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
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

// Forward request to Laravel public/index.php
require __DIR__ . '/../public/index.php';
