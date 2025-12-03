<?php

/**
 * Lädt alle Artikel einer Session
 */
function loadArticles($sessionId) {
    $dir = __DIR__ . "/../data/$sessionId";
    if (!is_dir($dir)) return [];
    
    $articles = [];
    $files = glob("$dir/*.md");
    
    foreach ($files as $file) {
        $parsed = parseMarkdownFile($file);
        $article = array_merge($parsed['meta'], ['body' => $parsed['body']]);
        
        // Sicherstellen dass outgoing_links ein Array ist
        if (!isset($article['outgoing_links'])) {
            $article['outgoing_links'] = [];
        }
        
        $articles[] = $article;
    }
    
    return $articles;
}

/**
 * Lädt einzelnen Artikel
 */
function loadArticle($sessionId, $articleId) {
    $filepath = __DIR__ . "/../data/$sessionId/$articleId.md";
    
    if (!file_exists($filepath)) return null;
    
    $parsed = parseMarkdownFile($filepath);
    $article = array_merge($parsed['meta'], ['body' => $parsed['body']]);
    
    // Sicherstellen dass outgoing_links ein Array ist
    if (!isset($article['outgoing_links'])) {
        $article['outgoing_links'] = [];
    }
    
    return $article;
}

/**
 * Sanitiert String-Eingaben (entfernt HTML-Tags und escaped)
 */
function sanitizeInput($value) {
    if (is_array($value)) {
        return array_map('sanitizeInput', $value);
    }
    if (!is_string($value)) {
        return $value;
    }
    
    // Erst Tags entfernen, dann HTML-Entities escapen
    $clean = strip_tags($value);
    return htmlspecialchars($clean, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Validiert und sanitiert URLs
 */
function sanitizeUrl($url) {
    if (empty($url)) return '';
    
    $url = trim($url);
    
    // Nur http/https erlauben
    if (!preg_match('/^https?:\/\//i', $url)) {
        return '';
    }
    
    // Gefährliche Protokolle blockieren
    if (preg_match('/^(javascript|data|vbscript):/i', $url)) {
        return '';
    }
    
    return htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Speichert Artikel
 */
function saveArticle($sessionId, $articleData) {
    $dir = __DIR__ . "/../data/$sessionId";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    // Sanitize alle String-Felder
    $articleData['title'] = sanitizeInput($articleData['title'] ?? '');
    $articleData['author'] = sanitizeInput($articleData['author'] ?? '');
    $articleData['body'] = sanitizeInput($articleData['body'] ?? '');
    
    // Titel auf 100 Zeichen begrenzen
    if (mb_strlen($articleData['title']) > 100) {
        $articleData['title'] = mb_substr($articleData['title'], 0, 100);
    }
    
    // Body auf 5.000 Zeichen begrenzen
    if (mb_strlen($articleData['body']) > 5000) {
        $articleData['body'] = mb_substr($articleData['body'], 0, 5000);
    }
    
    // Description auf 200 Zeichen begrenzen
    if (isset($articleData['description'])) {
        $articleData['description'] = sanitizeInput($articleData['description']);
        if (mb_strlen($articleData['description']) > 200) {
            $articleData['description'] = mb_substr($articleData['description'], 0, 200);
        }
    } else {
        $articleData['description'] = '';
    }
    
    // URLs speziell behandeln
    if (isset($articleData['image_url'])) {
        $articleData['image_url'] = sanitizeUrl($articleData['image_url']);
    }
    if (isset($articleData['image_author_url'])) {
        $articleData['image_author_url'] = sanitizeUrl($articleData['image_author_url']);
    }
    
    // image_author ist kein URL, normal sanitizen
    if (isset($articleData['image_author'])) {
        $articleData['image_author'] = sanitizeInput($articleData['image_author']);
    }
    
    // ID generieren falls neu
    if (!isset($articleData['id'])) {
        // Prüfen ob User bereits einen Artikel hat
        $existingArticle = getUserArticle($sessionId);
        if ($existingArticle !== null) {
            // User hat bereits einen Artikel
            throw new Exception('Du hast bereits einen Artikel in dieser Session. Bitte bearbeite deinen bestehenden Artikel.');
        }
        
        $articleData['id'] = generateChildFriendlySlug(5);
        
        // Prüfen ob Artikel-ID bereits existiert
        while (file_exists("$dir/{$articleData['id']}.md")) {
            $articleData['id'] = generateChildFriendlySlug(5);
        }
        
        $articleData['secret'] = generateChildFriendlySlug(8);
        $articleData['created_at'] = date('c');
    }
    
    $articleData['updated_at'] = date('c');
    
    // Slug generieren (nur bei neuem Artikel oder wenn Titel sich ändert)
    if (!isset($articleData['slug'])) {
        $articleData['slug'] = slugify($articleData['title']) . '-' . $articleData['id'];
    }
    
    // Validiere Bild-URL (wenn Unsplash konfiguriert ist)
    if (!empty($articleData['image_url'])) {
        // Nur bei Unsplash-URLs die Attribution prüfen
        if (defined('UNSPLASH_ACCESS_KEY') && isValidUnsplashUrl($articleData['image_url'])) {
            // Attribution-Daten sollten vorhanden sein bei neuen Bildern
            // Aber erlauben, dass alte Artikel ohne Attribution existieren können
            if (empty($articleData['image_author'])) {
                $articleData['image_author'] = '';
            }
            if (empty($articleData['image_author_url'])) {
                $articleData['image_author_url'] = '';
            }
        }
    } else {
        // Wenn kein Bild, dann auch keine Attribution-Daten speichern
        $articleData['image_author'] = '';
        $articleData['image_author_url'] = '';
    }
    
    // outgoing_links sicherstellen
    if (!isset($articleData['outgoing_links'])) {
        $articleData['outgoing_links'] = [];
    }
    
    // Body extrahieren
    $body = $articleData['body'];
    unset($articleData['body']);
    
    // Speichern
    $filepath = "$dir/{$articleData['id']}.md";
    writeMarkdownFile($filepath, $articleData, $body);
    
    // Secret in Session speichern
    if (!isset($_SESSION['article_secrets'])) {
        $_SESSION['article_secrets'] = [];
    }
    $_SESSION['article_secrets'][$articleData['id']] = $articleData['secret'];
    
    return $articleData;
}

/**
 * Gibt den Artikel des aktuellen Users zurück (falls vorhanden)
 */
function getUserArticle($sessionId) {
    if (!isset($_SESSION['article_secrets']) || empty($_SESSION['article_secrets'])) {
        return null;
    }
    
    $articles = loadArticles($sessionId);
    
    foreach ($articles as $article) {
        if (isset($_SESSION['article_secrets'][$article['id']])) {
            return $article;
        }
    }
    
    return null;
}

/**
 * Prüft ob URL von Unsplash stammt
 */
function isValidUnsplashUrl($url) {
    if (empty($url)) return true; // Leere URL ist erlaubt
    
    $parsedUrl = parse_url($url);
    if (!$parsedUrl || !isset($parsedUrl['host'])) {
        return false;
    }
    
    $host = strtolower($parsedUrl['host']);
    return $host === 'images.unsplash.com' || 
           $host === 'unsplash.com' || 
           str_ends_with($host, '.unsplash.com');
}

/**
 * Prüft, ob User Artikel bearbeiten darf
 */
function canEditArticle($articleId, $secret) {
    return isset($_SESSION['article_secrets'][$articleId]) && 
           $_SESSION['article_secrets'][$articleId] === $secret;
}

/**
 * Löscht Artikel (nur Admin)
 */
function deleteArticle($sessionId, $articleId) {
    $filepath = __DIR__ . "/../data/$sessionId/$articleId.md";
    
    if (file_exists($filepath)) {
        unlink($filepath);
        return true;
    }
    
    return false;
}

/**
 * Update ausgehende Links eines Artikels
 */
function updateArticleLinks($sessionId, $articleId, $linkIds) {
    $article = loadArticle($sessionId, $articleId);
    if (!$article) return false;
    
    $article['outgoing_links'] = $linkIds;
    $article['updated_at'] = date('c');
    
    // Speichern
    $body = $article['body'];
    unset($article['body']);
    
    $filepath = __DIR__ . "/../data/$sessionId/$articleId.md";
    writeMarkdownFile($filepath, $article, $body);
    
    return true;
}

/**
 * Sucht Artikel nach Titel/Autor
 */
function searchArticles($sessionId, $query) {
    $articles = loadArticles($sessionId);
    $results = [];
    
    $query = strtolower($query);
    
    foreach ($articles as $article) {
        $title = strtolower($article['title'] ?? '');
        $author = strtolower($article['author'] ?? '');
        
        if (strpos($title, $query) !== false || strpos($author, $query) !== false) {
            $results[] = $article;
        }
    }
    
    return $results;
}
