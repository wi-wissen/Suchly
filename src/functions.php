<?php

/**
 * Slugify - Wandelt Text in URL-freundlichen Slug um
 * Umlaute: ä->ae, ö->oe, ü->ue, ß->ss
 */
function slugify($text) {
    $text = strtolower($text);
    
    // Umlaute
    $umlauts = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'];
    $text = str_replace(array_keys($umlauts), array_values($umlauts), $text);
    
    // Nur Buchstaben, Zahlen, Bindestriche
    $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
    
    // Multiple Bindestriche zu einem
    $text = preg_replace('/-+/', '-', $text);
    
    // Bindestriche am Anfang/Ende entfernen
    return trim($text, '-');
}

/**
 * Generiert kinderfreundlichen Slug (5 Zeichen)
 * Ohne verwirrende Zeichen: 0, O, 1, I, l
 */
function generateChildFriendlySlug($length = 5) {
    $chars = '23456789abcdefghjkmnpqrstuvwxyz';
    $slug = '';
    for ($i = 0; $i < $length; $i++) {
        $slug .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $slug;
}

/**
 * Vollständiger Artikel-Slug
 * Format: "titel-slug-xyz78"
 */
function createArticleSlug($title) {
    return slugify($title) . '-' . generateChildFriendlySlug(5);
}

/**
 * Highlightet Keyword im Text (case-insensitive)
 * Zählt auch in "Drachenstube" wenn Keyword "Drache" ist
 */
function highlightKeyword($text, $keyword) {
    return preg_replace(
        '/(' . preg_quote($keyword, '/') . ')/i',
        '<mark>$1</mark>',
        $text
    );
}

/**
 * Parse Markdown-Datei mit YAML Front Matter
 * Gibt Array zurück: ['meta' => [...], 'body' => '...']
 */
function parseMarkdownFile($filepath) {
    $content = file_get_contents($filepath);
    
    // YAML Front Matter extrahieren
    if (preg_match('/^---\s*\n(.*?)\n---\s*\n(.*)$/s', $content, $matches)) {
        $yaml = $matches[1];
        $body = $matches[2];
        
        // Einfaches YAML-Parsing (für unsere Zwecke ausreichend)
        $meta = [];
        $currentKey = null;
        
        foreach (explode("\n", $yaml) as $line) {
            // Listen-Items
            if (preg_match('/^\s*-\s*(.+)$/', $line, $listMatch)) {
                if ($currentKey && is_array($meta[$currentKey])) {
                    $meta[$currentKey][] = trim($listMatch[1]);
                }
                continue;
            }
            
            // Key-Value Paare
            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $key = trim($key);
                $value = trim($value);
                
                // Listen-Schlüssel erkennen
                if ($key === 'outgoing_links' && empty($value)) {
                    $meta[$key] = [];
                    $currentKey = $key;
                    continue;
                }
                
                $meta[$key] = $value;
                $currentKey = null;
            }
        }
        
        return ['meta' => $meta, 'body' => trim($body)];
    }
    
    return ['meta' => [], 'body' => $content];
}

/**
 * Schreibt Artikel als Markdown-Datei
 */
function writeMarkdownFile($filepath, $meta, $body) {
    $yaml = "---\n";
    foreach ($meta as $key => $value) {
        if (is_array($value)) {
            $yaml .= "$key:\n";
            foreach ($value as $item) {
                $yaml .= "  - $item\n";
            }
        } else {
            $yaml .= "$key: $value\n";
        }
    }
    $yaml .= "---\n\n";
    
    file_put_contents($filepath, $yaml . $body);
}

/**
 * Generiert konsistente URLs für das Routing
 * 
 * @param string $sessionId Session-ID (z.B. "abc12")
 * @param string $path Pfad ohne führenden / (z.B. "admin" oder "mein-artikel-xyz78/edit")
 * @return string Vollständige URL (z.B. "/abc12/admin")
 */
function url($sessionId, $path = '') {
    $base = defined('BASE_URL') && !empty(BASE_URL) ? rtrim(BASE_URL, '/') : '';
    
    if (empty($path)) {
        return $base . '/' . $sessionId;
    }
    
    return $base . '/' . $sessionId . '/' . ltrim($path, '/');
}

/**
 * Generiert Artikel-URL
 * 
 * @param string $sessionId Session-ID
 * @param array $article Artikel-Daten mit 'slug' oder 'title' + 'id'
 * @param string $action Optional: 'edit' oder 'links' für Unter-Seiten
 * @return string Artikel-URL
 */
function articleUrl($sessionId, $article, $action = '') {
    $base = defined('BASE_URL') && !empty(BASE_URL) ? rtrim(BASE_URL, '/') : '';
    
    // Slug ermitteln
    $slug = null;
    if (isset($article['slug'])) {
        $slug = $article['slug'];
    } elseif (isset($article['title']) && isset($article['id'])) {
        // Slug aus Titel generieren und ID anhängen
        $slug = slugify($article['title']) . '-' . $article['id'];
    }
    
    if (!$slug) {
        return $base . '/' . $sessionId;
    }
    
    // URL zusammenbauen
    $url = $base . '/' . $sessionId . '/' . $slug;
    
    // Optional: Aktion anhängen (edit, links)
    if (!empty($action)) {
        $url .= '/' . $action;
    }
    
    return $url;
}

/**
 * Escaped HTML-Output
 */
function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Einfaches Markdown zu HTML (Basic-Rendering)
 */
function simpleMarkdown($text) {
    // Paragraphen
    $text = '<p>' . preg_replace('/\n\n/', '</p><p>', $text) . '</p>';
    
    // Bold
    $text = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $text);
    
    // Italic
    $text = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $text);
    
    // Links
    $text = preg_replace('/\[(.+?)\]\((.+?)\)/', '<a href="$2">$1</a>', $text);
    
    return $text;
}
