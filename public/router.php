<?php

/**
 * Router for the PHP built-in server (does what .htaccess does on Apache):
 *   php -S localhost:8000 -t public public/router.php
 *
 * Real files (CSS, images, favicons) are served directly, everything else goes to index.php.
 */

$file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if (is_file($file) && basename($file) !== 'api-unsplash.php') {
    return false;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
