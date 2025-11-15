<?php

// FriendlyCaptcha
define('FRIENDLYCAPTCHA_SITEKEY', 'YOUR_SITEKEY');
define('FRIENDLYCAPTCHA_SECRET', 'YOUR_SECRET');

// Unsplash API
// Wenn nicht benötigt, auskommentieren oder leer lassen
define('UNSPLASH_ACCESS_KEY', '_U6SGOkPGV3FOzW0qCMoDzvXc8TnTPb2JivkfMls960');

// App
define('BASE_URL', '');

// Unsplash API Route
if ($uri === 'api-unsplash.php' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    require 'api-unsplash.php';
    exit;
}

// ...existing code (andere Routes)...