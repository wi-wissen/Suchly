<?php
session_start();

// Config laden (falls vorhanden)
if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
}

require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/session.php';
require_once __DIR__ . '/../src/article.php';
require_once __DIR__ . '/../src/scoring.php';

// URL-Parameter auslesen
$sessionId = $_GET['session'] ?? null;
$articleId = $_GET['article'] ?? null;
$action = $_GET['action'] ?? ($sessionId ? 'search' : 'home');

// POST-Aktionen verarbeiten
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Session erstellen
    if ($action === 'create_session') {
        $searchTerm = $_POST['search_term'] ?? '';
        $captchaToken = $_POST['frc-captcha-solution'] ?? null;
        
        if (!empty($searchTerm)) {
            $result = createSession($searchTerm, $captchaToken);
            $_SESSION['new_session'] = $result;
            $base = defined('BASE_URL') && !empty(BASE_URL) ? rtrim(BASE_URL, '/') : '';
            header('Location: ' . $base . '/');
            exit;
        }
    }
    
    // Admin-Login
    if ($action === 'admin_login' && $sessionId) {
        $adminToken = $_POST['admin_token'] ?? '';
        if (adminLogin($sessionId, $adminToken)) {
            header("Location: " . url($sessionId));
            exit;
        } else {
            $_SESSION['error'] = 'Ungültiger Admin-Token';
            header("Location: " . url($sessionId));
            exit;
        }
    }
    
    // Admin-Logout
    if ($action === 'admin_logout' && $sessionId) {
        adminLogout($sessionId);
        header("Location: " . url($sessionId));
        exit;
    }
    
    // Artikel speichern
    if (($action === 'create' || $action === 'edit') && $sessionId) {
        // Prüfen ob Session schreibgeschützt ist
        if (isReadOnlySession($sessionId)) {
            $_SESSION['error'] = 'Die Demo-Session ist schreibgeschützt. Erstelle deine eigene Session!';
            header("Location: " . url($sessionId));
            exit;
        }
        
        $articleData = [
            'title' => $_POST['title'] ?? '',
            'author' => $_POST['author'] ?? '',
            'description' => $_POST['description'] ?? '',
            'image_url' => $_POST['image_url'] ?? '',
            'image_author' => $_POST['image_author'] ?? '',
            'image_author_url' => $_POST['image_author_url'] ?? '',
            'body' => $_POST['body'] ?? '',
            'outgoing_links' => $_POST['links'] ?? [], // Links direkt aus Formular
        ];
        
        // Bei Edit: ID und Secret übernehmen
        if ($action === 'edit' && $articleId) {
            $existingArticle = loadArticle($sessionId, $articleId);
            $secret = $_POST['secret'] ?? '';
            
            if ($existingArticle && canEditArticle($articleId, $secret)) {
                $articleData['id'] = $articleId;
                $articleData['secret'] = $secret;
                $articleData['slug'] = $existingArticle['slug'];
                $articleData['created_at'] = $existingArticle['created_at'];
            } else {
                $_SESSION['error'] = 'Sie haben keine Berechtigung, diesen Artikel zu bearbeiten.';
                header("Location: " . url($sessionId));
                exit;
            }
        }
        
        try {
            $savedArticle = saveArticle($sessionId, $articleData);
            
            // Success-Message
            if ($action === 'create') {
                $_SESSION['success'] = 'Artikel erfolgreich erstellt! Du kannst ihn jederzeit bearbeiten.';
            } else {
                $_SESSION['success'] = 'Änderungen gespeichert!';
            }
            
            // Weiterleitung zur Bearbeiten-Seite
            header("Location: " . articleUrl($sessionId, $savedArticle, 'edit'));
            exit;
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            header("Location: " . url($sessionId));
            exit;
        }
    }
    
    // Links aktualisieren
    if ($action === 'update_links' && $sessionId && $articleId) {
        $linkIds = $_POST['links'] ?? [];
        updateArticleLinks($sessionId, $articleId, $linkIds);
        
        $article = loadArticle($sessionId, $articleId);
        header("Location: " . articleUrl($sessionId, $article));
        exit;
    }
    
    // Artikel löschen (nur Admin)
    if ($action === 'delete' && $sessionId && $articleId && isAdmin($sessionId)) {
        deleteArticle($sessionId, $articleId);
        header("Location: " . url($sessionId));
        exit;
    }
    
    // Scoring-Rules aktualisieren (nur Admin)
    if ($action === 'update_scoring' && $sessionId && isAdmin($sessionId)) {
        $rules = [];
        foreach ($_POST['rules'] as $key => $rule) {
            $rules[$key] = [
                'points' => intval($rule['points'] ?? 0),
                'enabled' => isset($rule['enabled']) && $rule['enabled'] === 'on'
            ];
            // Target-Wert für optimal_length speichern
            if ($key === 'optimal_length' && isset($rule['target'])) {
                $rules[$key]['target'] = intval($rule['target']);
            }
        }
        updateScoringRules($sessionId, $rules);
        $_SESSION['success'] = 'Einstellungen gespeichert';
        header("Location: " . url($sessionId, 'admin'));
        exit;
    }
}

// Session laden (falls vorhanden)
$session = $sessionId ? loadSession($sessionId) : null;

// Wenn Session nicht gefunden
if ($sessionId && !$session) {
    $_SESSION['error'] = 'Session nicht gefunden';
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Views laden
$viewPath = __DIR__ . '/../views/';

switch($action) {
    case 'search':
        include $viewPath . 'search.php';
        break;
    
    case 'article':
        include $viewPath . 'article-view.php';
        break;
    
    case 'create':
    case 'edit':
        include $viewPath . 'article-form.php';
        break;
    
    case 'links':
        include $viewPath . 'article-links.php';
        break;
    
    case 'admin':
        if (!isAdmin($sessionId)) {
            $_SESSION['error'] = 'Zugriff verweigert';
            header("Location: {$_SERVER['PHP_SELF']}?session=$sessionId");
            exit;
        }
        include $viewPath . 'admin-settings.php';
        break;
    
    case 'home':
    default:
        include $viewPath . 'home.php';
        break;
}
