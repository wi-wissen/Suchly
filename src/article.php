<?php

/**
 * Articles: one Markdown file per article in data/<sessionId>/<articleId>.md.
 * Text fields are stored HTML-escaped (see sanitizeInput).
 */

const ARTICLE_COLORS = [
    '#7a2fb8' => 'Lila',
    '#1b56c4' => 'Blau',
    '#186b33' => 'Grün',
    '#b3471d' => 'Orange',
    '#0f6b73' => 'Petrol',
];

const ARTICLE_FONTS = [
    'classic' => ['label' => 'Klassisch', 'css' => "'Fraunces', Georgia, serif"],
    'modern' => ['label' => 'Modern', 'css' => "'Inter', Arial, sans-serif"],
    'playful' => ['label' => 'Verspielt', 'css' => "'Comic Neue', 'Comic Sans MS', cursive"],
    'tech' => ['label' => 'Technik', 'css' => "'Courier Prime', 'Courier New', monospace"],
];

function isValidArticleId($articleId) {
    return is_string($articleId) && preg_match('/^[a-z0-9]{5}$/', $articleId) === 1;
}

/**
 * Fills in defaults for fields older articles do not have.
 */
function normalizeArticle($article) {
    $article['outgoing_links'] = $article['outgoing_links'] ?? [];
    $article['site_name'] = ($article['site_name'] ?? '') !== '' ? $article['site_name'] : ($article['author'] ?? '');
    $article['color'] = array_key_exists($article['color'] ?? '', ARTICLE_COLORS) ? $article['color'] : '#1b56c4';
    $article['font'] = array_key_exists($article['font'] ?? '', ARTICLE_FONTS) ? $article['font'] : 'modern';
    $article['ai_used'] = ($article['ai_used'] ?? '') === 'yes' ? 'yes' : 'no';
    foreach (['title', 'author', 'description', 'image_url', 'image_author', 'image_author_url'] as $key) {
        $article[$key] = $article[$key] ?? '';
    }
    return $article;
}

/**
 * Loads all articles of a class, keyed by article id.
 */
function loadArticles($sessionId) {
    $dir = sessionDir($sessionId);
    if (!is_dir($dir)) {
        return [];
    }

    $articles = [];
    foreach (glob("$dir/*.md") as $file) {
        $parsed = parseMarkdownFile($file);
        $article = normalizeArticle(array_merge($parsed['meta'], ['body' => $parsed['body']]));
        if (isset($article['id'])) {
            $articles[$article['id']] = $article;
        }
    }

    return $articles;
}

function loadArticle($sessionId, $articleId) {
    if (!isValidArticleId($articleId)) {
        return null;
    }
    $filepath = sessionDir($sessionId) . "/$articleId.md";
    if (!file_exists($filepath)) {
        return null;
    }
    $parsed = parseMarkdownFile($filepath);
    return normalizeArticle(array_merge($parsed['meta'], ['body' => $parsed['body']]));
}

/**
 * Removes HTML tags and escapes the text.
 */
function sanitizeInput($value) {
    if (!is_string($value)) {
        return '';
    }
    return htmlspecialchars(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Allows only http(s) URLs or local paths below /images/.
 */
function sanitizeUrl($url) {
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (!preg_match('/^https?:\/\//i', $url) && !preg_match('#^/images/[a-z0-9/._-]+$#i', $url)) {
        return '';
    }
    return htmlspecialchars($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function limitLength($text, $max) {
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max) : $text;
}

/**
 * Creates or updates an article from form input.
 * Only fields that kids can edit are taken from $input.
 * Throws an Exception with a German message for the UI.
 */
function saveArticle($sessionId, $input, $existing = null) {
    $dir = sessionDir($sessionId);

    $article = $existing ?? [];
    $article['author'] = limitLength(sanitizeInput(trim($input['author'] ?? '')), 40);
    $article['site_name'] = limitLength(sanitizeInput(trim($input['site_name'] ?? '')), 40);
    $article['title'] = limitLength(sanitizeInput(trim($input['title'] ?? '')), 100);
    $article['description'] = limitLength(sanitizeInput(trim($input['description'] ?? '')), 200);
    $body = limitLength(sanitizeInput(str_replace("\r", '', $input['body'] ?? '')), 5000);

    if ($article['author'] === '') {
        throw new Exception('Bitte gib deinen Namen an.');
    }
    if ($article['title'] === '') {
        throw new Exception('Bitte gib eine Überschrift ein.');
    }

    $article['color'] = array_key_exists($input['color'] ?? '', ARTICLE_COLORS) ? $input['color'] : '#1b56c4';
    $article['font'] = array_key_exists($input['font'] ?? '', ARTICLE_FONTS) ? $input['font'] : 'modern';
    $article['ai_used'] = !empty($input['ai_used']) ? 'yes' : 'no';

    // Title image (Unsplash) with credit.
    $article['image_url'] = sanitizeUrl($input['image_url'] ?? '');
    if ($article['image_url'] !== '') {
        $article['image_author'] = limitLength(sanitizeInput($input['image_author'] ?? ''), 80);
        $article['image_author_url'] = sanitizeUrl($input['image_author_url'] ?? '');
    } else {
        $article['image_author'] = '';
        $article['image_author_url'] = '';
    }

    if (!isset($article['id'])) {
        if (getUserArticle($sessionId) !== null) {
            throw new Exception('Du hast schon einen Artikel in dieser Klasse. Du kannst ihn bearbeiten.');
        }
        do {
            $article['id'] = generateChildFriendlySlug(5);
        } while (file_exists("$dir/{$article['id']}.md"));
        $article['secret'] = generateChildFriendlySlug(8);
        $article['created_at'] = date('c');
    }

    // Links to classmates come from the mentions in the text; links to itself do not count.
    $article['outgoing_links'] = array_values(array_filter(
        parseMentions($body),
        fn($id) => $id !== $article['id'] && file_exists("$dir/$id.md")
    ));

    $article['slug'] = (slugify($article['title']) ?: 'artikel') . '-' . $article['id'];
    $article['updated_at'] = date('c');

    // Fixed field order keeps the files readable.
    $meta = [];
    foreach (['id', 'secret', 'title', 'slug', 'author', 'site_name', 'description', 'color', 'font', 'ai_used',
              'image_url', 'image_author', 'image_author_url', 'outgoing_links', 'created_at', 'updated_at'] as $key) {
        $meta[$key] = $article[$key] ?? '';
    }

    writeMarkdownFile("$dir/{$article['id']}.md", $meta, $body);

    $_SESSION['article_secrets'][$article['id']] = $article['secret'];

    return loadArticle($sessionId, $article['id']);
}

/**
 * Returns the article written in this browser, if any.
 */
function getUserArticle($sessionId) {
    foreach ($_SESSION['article_secrets'] ?? [] as $articleId => $secret) {
        $article = loadArticle($sessionId, $articleId);
        if ($article && hash_equals((string) $article['secret'], (string) $secret)) {
            return $article;
        }
    }
    return null;
}

/**
 * Kids may edit their own article; teachers may edit every article of their class.
 */
function canEditArticle($sessionId, $article) {
    if (isReadOnlySession($sessionId)) {
        return false;
    }
    if (isAdmin($sessionId)) {
        return true;
    }
    $secret = $_SESSION['article_secrets'][$article['id']] ?? null;
    return $secret !== null && hash_equals((string) $article['secret'], (string) $secret);
}

function deleteArticle($sessionId, $articleId) {
    if (!isValidArticleId($articleId)) {
        return false;
    }
    $filepath = sessionDir($sessionId) . "/$articleId.md";
    if (file_exists($filepath)) {
        unlink($filepath);
        deleteAdsOfArticle($sessionId, $articleId);
        return true;
    }
    return false;
}

/**
 * Article ids that link to the given article.
 */
function incomingLinks($articleId, $allArticles) {
    $ids = [];
    foreach ($allArticles as $other) {
        if (in_array($articleId, $other['outgoing_links'] ?? [], true)) {
            $ids[] = $other['id'];
        }
    }
    return $ids;
}

/**
 * Splits plain text into sentences.
 */
function splitSentences($text) {
    $parts = preg_split('/(?<=[.!?])\s+|\n+/u', (string) $text);
    return array_values(array_filter(array_map('trim', $parts), fn($s) => $s !== ''));
}

/**
 * Short display name for snippets, e.g. "Ari Feuerwand" -> "Ari F."
 */
function shortAuthor($author) {
    $parts = preg_split('/\s+/', trim(decodeStored($author)));
    if (count($parts) < 2) {
        return $parts[0] ?? '';
    }
    $first = array_shift($parts);
    if (in_array($first, ['Dr.', 'Prof.'], true) && count($parts) >= 2) {
        $first .= ' ' . array_shift($parts);
    }
    return $first . ' ' . mb_substr(end($parts), 0, 1) . '.';
}
