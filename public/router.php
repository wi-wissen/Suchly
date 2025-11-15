<?php
/**
 * Router für PHP Built-in Server
 * Simuliert .htaccess URL-Rewriting
 */

// Debug-Modus (auf false setzen in Production)
$debug = true;

// Wenn es eine echte Datei ist, lass PHP sie direkt ausliefern
if (file_exists(__DIR__ . $_SERVER['REQUEST_URI']) && is_file(__DIR__ . $_SERVER['REQUEST_URI'])) {
    return false;
}

// Parse URL
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// API-Routen
if (preg_match('#^api/unsplash$#', $uri)) {
    if ($debug) error_log("MATCH: API Unsplash");
    require __DIR__ . '/api-unsplash.php';
    return true;
}

if ($debug) {
    error_log("=== ROUTER DEBUG ===");
    error_log("REQUEST_URI: " . $_SERVER['REQUEST_URI']);
    error_log("Parsed URI: " . $uri);
    error_log("REQUEST_METHOD: " . $_SERVER['REQUEST_METHOD']);
}

// Session-ID Pattern: 5 Zeichen (a-z0-9)
$sessionPattern = '([a-z0-9]{5})';
$articleIdPattern = '([a-z0-9]{5})';

// Home
if (empty($uri)) {
    if ($debug) error_log("MATCH: Home");
    // Nur 'action' setzen, wenn nicht bereits vorhanden (z.B. von POST ?action=create_session)
    if (!isset($_GET['action'])) {
        $_GET['action'] = 'home';
    }
    require __DIR__ . '/index.php';
    return true;
}

// Admin-Logout: /abc12/admin/logout
if (preg_match("#^{$sessionPattern}/admin/logout$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Admin-Logout - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'admin_logout';
    require __DIR__ . '/index.php';
    return true;
}

// Admin-Login: /abc12/admin/login
if (preg_match("#^{$sessionPattern}/admin/login$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Admin-Login - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'admin_login';
    require __DIR__ . '/index.php';
    return true;
}

// Admin-Update: /abc12/admin/update
if (preg_match("#^{$sessionPattern}/admin/update$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Admin-Update - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'update_scoring';
    require __DIR__ . '/index.php';
    return true;
}

// Admin: /abc12/admin
if (preg_match("#^{$sessionPattern}/admin$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Admin - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'admin';
    require __DIR__ . '/index.php';
    return true;
}

// Delete: /abc12/delete/xyz78
if (preg_match("#^{$sessionPattern}/delete/{$articleIdPattern}$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Delete - Session: {$matches[1]}, Article: {$matches[2]}");
    $_GET['session'] = $matches[1];
    $_GET['article'] = $matches[2];
    $_GET['action'] = 'delete';
    require __DIR__ . '/index.php';
    return true;
}

// Links-Update: /abc12/links/xyz78/update
if (preg_match("#^{$sessionPattern}/links/{$articleIdPattern}/update$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Links-Update - Session: {$matches[1]}, Article: {$matches[2]}");
    $_GET['session'] = $matches[1];
    $_GET['article'] = $matches[2];
    $_GET['action'] = 'update_links';
    require __DIR__ . '/index.php';
    return true;
}

// Artikel bearbeiten: /abc12/titel-xyz78/edit
if (preg_match("#^{$sessionPattern}/([a-z0-9\-]+)-{$articleIdPattern}/edit$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Edit - Session: {$matches[1]}, Slug: {$matches[2]}, Article: {$matches[3]}");
    $_GET['session'] = $matches[1];
    $_GET['article'] = $matches[3];
    $_GET['action'] = 'edit';
    require __DIR__ . '/index.php';
    return true;
}

// Links aktualisieren: /abc12/titel-xyz78/links
if (preg_match("#^{$sessionPattern}/([a-z0-9\-]+)-{$articleIdPattern}/links$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Links - Session: {$matches[1]}, Slug: {$matches[2]}, Article: {$matches[3]}");
    $_GET['session'] = $matches[1];
    $_GET['article'] = $matches[3];
    $_GET['action'] = 'links';
    require __DIR__ . '/index.php';
    return true;
}

// New: /abc12/new
if (preg_match("#^{$sessionPattern}/new$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: New - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'create';
    require __DIR__ . '/index.php';
    return true;
}

// Session: /abc12
if (preg_match("#^{$sessionPattern}$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Session - Session: {$matches[1]}");
    $_GET['session'] = $matches[1];
    $_GET['action'] = 'search';
    require __DIR__ . '/index.php';
    return true;
}

// Artikel: /abc12/titel-slug-xyz78
if (preg_match("#^{$sessionPattern}/([a-z0-9\-]+)-{$articleIdPattern}$#", $uri, $matches)) {
    if ($debug) error_log("MATCH: Artikel - Session: {$matches[1]}, Slug: {$matches[2]}, Article: {$matches[3]}");
    $_GET['session'] = $matches[1];
    $_GET['article'] = $matches[3];
    $_GET['action'] = 'article';
    require __DIR__ . '/index.php';
    return true;
}

// 404 - Nicht gefunden
if ($debug) {
    error_log("NO MATCH - 404!");
    error_log("Tested patterns:");
    error_log("  - Home: empty");
    error_log("  - Session: ^([a-z0-9]{5})$");
    error_log("  - Article: ^([a-z0-9]{5})/([a-z0-9\-]+)-([a-z0-9]{5})$");
    error_log("  - New: ^([a-z0-9]{5})/new$");
    error_log("  - Edit: ^([a-z0-9]{5})/edit/([a-z0-9]{5})$");
    error_log("  - Links: ^([a-z0-9]{5})/links/([a-z0-9]{5})$");
    error_log("  - Admin: ^([a-z0-9]{5})/admin$");
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>404 - Seite nicht gefunden</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .error-box { background: #fee; border: 2px solid #c33; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .debug-box { background: #f0f0f0; border: 1px solid #ccc; border-radius: 8px; padding: 15px; margin: 20px 0; font-family: monospace; font-size: 12px; }
        h1 { color: #c33; }
        code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; }
        a { color: #0066cc; }
    </style>
</head>
<body>
    <h1>404 - Seite nicht gefunden</h1>
    
    <div class="error-box">
        <p><strong>Die angeforderte URL konnte nicht gefunden werden.</strong></p>
        <p>URI: <code><?= htmlspecialchars($uri) ?></code></p>
    </div>
    
    <div class="debug-box">
        <h3>🔍 Debug-Informationen:</h3>
        <p><strong>REQUEST_URI:</strong> <code><?= htmlspecialchars($_SERVER['REQUEST_URI']) ?></code></p>
        <p><strong>Geparste URI:</strong> <code><?= htmlspecialchars($uri) ?></code></p>
        <p><strong>REQUEST_METHOD:</strong> <code><?= htmlspecialchars($_SERVER['REQUEST_METHOD']) ?></code></p>
        
        <h4>Erwartete URL-Muster:</h4>
        <ul>
            <li>Home: <code>/</code></li>
            <li>Session: <code>/abc12</code> (5 Zeichen: a-z, 0-9)</li>
            <li>Artikel: <code>/abc12/mein-titel-xyz78</code></li>
            <li>Neu: <code>/abc12/new</code></li>
            <li>Bearbeiten: <code>/abc12/edit/xyz78</code></li>
            <li>Links: <code>/abc12/links/xyz78</code></li>
            <li>Admin: <code>/abc12/admin</code></li>
        </ul>
        
        <h4>Prüfungen:</h4>
        <ul>
            <li>Session-Pattern <code>([a-z0-9]{5})</code>: <?= preg_match("#^([a-z0-9]{5})$#", $uri) ? '✅ Match' : '❌ Kein Match' ?></li>
            <li>Artikel-Pattern <code>([a-z0-9]{5})/([a-z0-9\-]+)-([a-z0-9]{5})</code>: <?= preg_match("#^([a-z0-9]{5})/([a-z0-9\-]+)-([a-z0-9]{5})$#", $uri) ? '✅ Match' : '❌ Kein Match' ?></li>
        </ul>
    </div>
    
    <p><a href="/">← Zurück zur Startseite</a></p>
    
    <hr>
    <p style="color: #666; font-size: 12px;">
        Tipp: Überprüfe die Logs im Terminal (<?= defined('PHP_VERSION') ? 'PHP ' . PHP_VERSION : 'PHP' ?>)
    </p>
</body>
</html>
<?php
return true;
