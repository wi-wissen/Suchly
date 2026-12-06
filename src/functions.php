<?php

/**
 * General helpers: slugs, Markdown files, URLs, escaping, Markdown rendering, money.
 */

/**
 * Turns text into a URL-friendly slug (ä -> ae, ö -> oe, ü -> ue, ß -> ss).
 */
function slugify($text) {
    $text = mb_strtolower(html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

    $umlauts = ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss'];
    $text = str_replace(array_keys($umlauts), array_values($umlauts), $text);

    $text = preg_replace('/[^a-z0-9\-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);

    return trim($text, '-');
}

/**
 * Generates a child-friendly random id without confusing characters (0, O, 1, I, l).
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
 * Parses a Markdown file with YAML front matter.
 * Returns ['meta' => [...], 'body' => '...'].
 */
function parseMarkdownFile($filepath) {
    $content = file_get_contents($filepath);

    if (preg_match('/^---\s*\n(.*?)\n---\s*\n(.*)$/s', $content, $matches)) {
        $yaml = $matches[1];
        $body = $matches[2];

        // Minimal YAML parsing: "key: value" pairs and the list "outgoing_links".
        $meta = [];
        $currentKey = null;

        foreach (explode("\n", $yaml) as $line) {
            if (preg_match('/^\s*-\s*(.+)$/', $line, $listMatch)) {
                if ($currentKey && is_array($meta[$currentKey])) {
                    $meta[$currentKey][] = trim($listMatch[1]);
                }
                continue;
            }

            if (strpos($line, ':') !== false) {
                list($key, $value) = explode(':', $line, 2);
                $key = trim($key);
                $value = trim($value);

                if ($key === 'outgoing_links' && $value === '') {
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
 * Writes an article as a Markdown file with YAML front matter.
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
            // Line breaks would break the simple YAML format.
            $value = str_replace(["\r", "\n"], ' ', (string) $value);
            $yaml .= "$key: $value\n";
        }
    }
    $yaml .= "---\n\n";

    file_put_contents($filepath, $yaml . $body, LOCK_EX);
}

/**
 * Base path for generated URLs (empty for a root installation).
 */
function baseUrl() {
    return defined('BASE_URL') && !empty(BASE_URL) ? rtrim(BASE_URL, '/') : '';
}

/**
 * Builds a URL inside a class, e.g. url('abc12', 'search', ['q' => 'drache']).
 */
function url($sessionId, $path = '', $query = []) {
    $url = baseUrl() . '/' . $sessionId;
    if ($path !== '') {
        $url .= '/' . ltrim($path, '/');
    }
    if (!empty($query)) {
        $url .= '?' . http_build_query($query);
    }
    return $url;
}

/**
 * Builds the URL of an article, optionally with a sub page ("edit") and query parameters.
 */
function articleUrl($sessionId, $article, $action = '', $query = []) {
    $slug = $article['slug'] ?? null;
    if (!$slug && isset($article['title'], $article['id'])) {
        $slug = slugify($article['title']) . '-' . $article['id'];
    }
    if (!$slug) {
        return url($sessionId);
    }

    $path = $slug . ($action !== '' ? '/' . $action : '');
    return url($sessionId, $path, $query);
}

/**
 * Escapes text for HTML output.
 */
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

/**
 * Article texts are stored HTML-escaped (see sanitizeInput). This returns the raw text.
 */
function decodeStored($text) {
    return html_entity_decode((string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Mentions are written as Markdown links with an "@" target: [Aylin](@k2j8n).
 * Returns the mentioned article ids in order of appearance, without duplicates.
 */
function parseMentions($body) {
    preg_match_all('/\[([^\]\n]+)\]\(@([a-z0-9]{5})\)/', (string) $body, $matches);
    return array_values(array_unique($matches[2]));
}

/**
 * Plain text version of a stored article body: no Markdown, mentions reduced to their names.
 */
function plainText($body) {
    $text = decodeStored($body);
    $text = preg_replace('/\[([^\]\n]+)\]\((?:@[a-z0-9]{5}|https?:\/\/[^)\s]+)\)/', '$1', $text);
    $text = preg_replace('/^#{1,6}\s*/m', '', $text);
    $text = str_replace(['**', '__'], '', $text);
    $text = preg_replace('/(?<!\w)[*_](\S[^*_\n]*?)[*_](?!\w)/u', '$1', $text);
    return trim($text);
}

/**
 * Renders the small Markdown subset used in articles to HTML.
 * Input is the stored (already HTML-escaped) body.
 *
 * Supported: paragraphs, "## heading", **bold**, *italic*, [text](https://…), mentions [Name](@id).
 *
 * @param callable|null $mentionUrl fn(string $articleId): ?string, returns the URL of a mentioned article
 * @param array $highlightTerms optional search terms to wrap in <mark>
 */
function renderMarkdown($stored, $mentionUrl = null, $highlightTerms = []) {
    $html = '';
    $blocks = preg_split('/\n\s*\n/', str_replace("\r", '', (string) $stored));

    foreach ($blocks as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }

        if (preg_match('/^(#{1,6})\s*(.+)$/s', $block, $m)) {
            $html .= '<h2>' . renderInline($m[2], $mentionUrl, $highlightTerms) . '</h2>';
            continue;
        }

        // A heading line directly followed by text in the same block.
        if (preg_match('/^(#{1,6})\s*([^\n]+)\n(.+)$/s', $block, $m)) {
            $html .= '<h2>' . renderInline($m[2], $mentionUrl, $highlightTerms) . '</h2>';
            $block = $m[3];
        }

        $html .= '<p>' . nl2br(renderInline($block, $mentionUrl, $highlightTerms)) . '</p>';
    }

    return $html;
}

/**
 * Inline Markdown for renderMarkdown().
 */
function renderInline($text, $mentionUrl, $highlightTerms) {
    if (!empty($highlightTerms)) {
        $text = highlightTerms($text, $highlightTerms);
    }

    $text = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $text);
    $text = preg_replace('/(?<![\w*])\*(\S(?:.*?\S)?)\*(?![\w*])/s', '<em>$1</em>', $text);

    // Mentions: [Name](@id)
    $text = preg_replace_callback('/\[([^\]\n]+)\]\(@([a-z0-9]{5})\)/', function ($m) use ($mentionUrl) {
        $href = $mentionUrl ? $mentionUrl($m[2]) : null;
        if (!$href) {
            return '<span class="mention mention-missing">' . $m[1] . '</span>';
        }
        return '<a class="mention" href="' . e($href) . '">' . $m[1] . '</a>';
    }, $text);

    // External links: only http(s) is allowed.
    $text = preg_replace_callback('/\[([^\]\n]+)\]\((https?:\/\/[^)\s]+)\)/', function ($m) {
        return '<a href="' . $m[2] . '" target="_blank" rel="noopener nofollow">' . $m[1] . '</a>';
    }, $text);

    return $text;
}

/**
 * Wraps search terms in <mark>, without touching HTML tags or entities.
 */
function highlightTerms($html, $terms) {
    $terms = array_filter($terms, fn($t) => $t !== '');
    if (empty($terms)) {
        return $html;
    }
    usort($terms, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $pattern = implode('|', array_map(fn($t) => preg_replace('/\\\\ /', '\s+', preg_quote(e($t), '/')), $terms));

    // Split into tags/entities and text so only the text parts are highlighted.
    $parts = preg_split('/(<[^>]+>|&[#a-zA-Z0-9]+;)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $part) {
        if ($part === '' || $part[0] === '<' || ($part[0] === '&' && substr($part, -1) === ';')) {
            continue;
        }
        $parts[$i] = preg_replace('/(' . $pattern . ')/iu', '<mark>$1</mark>', $part);
    }
    return implode('', $parts);
}

/**
 * Formats cents as Euro, e.g. 2040 -> "20,40 €".
 */
function formatEuro($cents) {
    return number_format(((int) $cents) / 100, 2, ',', '.') . ' €';
}

/**
 * Parses user input like "0,80", "0.8" or "1 €" into cents. Returns null for invalid input.
 */
function parseEuroToCents($input) {
    $value = trim(str_replace(['€', ' '], '', (string) $input));
    $value = str_replace(',', '.', $value);
    if ($value === '' || !is_numeric($value)) {
        return null;
    }
    return (int) round(((float) $value) * 100);
}

/**
 * Reads and clears a flash message from the PHP session.
 */
function flash($key) {
    if (!isset($_SESSION[$key])) {
        return null;
    }
    $message = $_SESSION[$key];
    unset($_SESSION[$key]);
    return $message;
}

/**
 * Redirects and stops the request.
 */
function redirect($location) {
    header('Location: ' . $location);
    exit;
}
