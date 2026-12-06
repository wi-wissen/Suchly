<?php

/**
 * Small helpers used by the views.
 */

/**
 * The colorful "Suchly" wordmark.
 */
function wordmark($class = '', $href = null) {
    $letters = '';
    foreach (['S', 'u', 'c', 'h', 'l', 'y'] as $i => $letter) {
        $letters .= '<span class="c' . ($i + 1) . '">' . $letter . '</span>';
    }
    $tag = $href ? 'a href="' . e($href) . '"' : 'span';
    $close = $href ? 'a' : 'span';
    return "<$tag class=\"wordmark $class\" aria-label=\"Suchly\">$letters</$close>";
}

function searchIcon($size = 16, $color = '#fff') {
    return '<svg aria-hidden="true" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="' . $color . '" stroke-width="3"><circle cx="10" cy="10" r="6.5"/><path d="M15 15l6 6"/></svg>';
}

function sparkleIcon() {
    return '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#3b78e7" stroke-width="2"><path d="M12 3l2.2 5.8L20 11l-5.8 2.2L12 19l-2.2-5.8L4 11l5.8-2.2z"/></svg>';
}

/**
 * Mixes a hex color with white, e.g. for light icon backgrounds.
 */
function tint($hex, $amount = 0.86) {
    $hex = ltrim($hex, '#');
    $rgb = array_map('hexdec', str_split($hex, 2));
    $mixed = array_map(fn($c) => (int) round($c + (255 - $c) * $amount), $rgb);
    return sprintf('#%02x%02x%02x', ...$mixed);
}

/**
 * Round site icon with the first letter of the website name in the kid's color.
 */
function siteIcon($article) {
    $name = decodeStored($article['site_name'] ?: $article['author']);
    $letter = mb_strtoupper(mb_substr($name, 0, 1)) ?: '?';
    return '<span class="site-icon" style="background:' . tint($article['color']) . ';color:' . e($article['color']) . '">' . e($letter) . '</span>';
}

function siteHost() {
    if (defined('SITE_HOST') && SITE_HOST !== '') {
        return SITE_HOST;
    }
    return $_SERVER['HTTP_HOST'] ?? 'localhost';
}

/**
 * Breadcrumb-like address, e.g. "suchly.wi7.net › k7b2x › der-feuerspuckende-drache".
 */
function displayAddress($sessionId, $article) {
    $slug = preg_replace('/-[a-z0-9]{5}$/', '', $article['slug']);
    return siteHost() . ' › ' . $sessionId . ' › ' . $slug;
}

/**
 * Full address shown in the visit bar of an article.
 */
function fullAddress($sessionId, $article) {
    return siteHost() . '/' . $sessionId . '/' . $article['slug'];
}

/**
 * Text excerpt around the first search term, search terms in bold.
 */
function snippet($article, $terms, $length = 170) {
    // Line breaks after headings become a full stop, so they do not run into the next sentence.
    $text = normalizeSpaces(preg_replace('/([^.!?:\s])[ \t]*\n+/u', '$1. ', plainText($article['body'])));
    if ($text === '') {
        $text = decodeStored($article['description']);
    }
    $lower = mb_strtolower($text);

    $start = 0;
    foreach ($terms as $term) {
        $pos = mb_strpos($lower, $term);
        if ($pos !== false && ($start === 0 || $pos < $start)) {
            $start = $pos;
        }
    }
    // Start at a word boundary a little before the first hit.
    if ($start > 60) {
        $start = $start - 50;
        $space = mb_strpos($text, ' ', $start);
        $start = $space !== false ? $space + 1 : $start;
    } else {
        $start = 0;
    }

    $excerpt = mb_substr($text, $start, $length);
    if ($start + $length < mb_strlen($text)) {
        $cut = mb_strrpos($excerpt, ' ');
        $excerpt = ($cut ? mb_substr($excerpt, 0, $cut) : $excerpt) . ' …';
    }
    if ($start > 0) {
        $excerpt = '… ' . $excerpt;
    }

    return boldTerms(e($excerpt), $terms);
}

function boldTerms($html, $terms) {
    $marked = highlightTerms($html, $terms);
    return str_replace(['<mark>', '</mark>'], ['<b>', '</b>'], $marked);
}

/**
 * Points with sign for the breakdown, e.g. "+30", "−50", "0".
 */
function signedPoints($points) {
    if ($points > 0) {
        return '+' . formatPoints($points);
    }
    if ($points < 0) {
        return '−' . formatPoints(abs($points));
    }
    return '0';
}

/**
 * Human description of an enabled rule for the "So rankt Suchly" panel.
 */
function ruleSummary($key, $rule) {
    $p = formatPoints($rule['points']);
    switch ($key) {
        case 'title_match': return ['Suchwort in der Überschrift', "+$p je Wort"];
        case 'keyword_in_text':
            $max = (int) ($rule['max_count'] ?? 0);
            return ['Suchwort im Text' . ($max > 0 ? " (höchstens {$max}-mal)" : ''), "+$p je Treffer"];
        case 'keyword_density': return ['Anteil der Suchwörter am Text', "bis +$p"];
        case 'has_image': return ['Bild vorhanden', "+$p"];
        case 'optimal_length': return ['Textlänge nah an ' . (int) $rule['target'] . ' Wörtern', "bis +$p"];
        case 'outgoing_links': return ['Du verweist auf andere', "+$p je Verweis"];
        case 'incoming_links': return ['Andere verweisen auf dich', "+$p je Verweis"];
        case 'weighted_incoming_links': return ['Verweise von starken Artikeln', "$p % ihrer Punkte"];
        case 'keyword_stuffing_penalty': return ['Suchwort mehrmals hintereinander', "−$p je Wiederholung"];
        case 'keyword_share_penalty': return ['Mehr als ' . formatPoints($rule['threshold']) . ' % Suchwörter', "−$p"];
        case 'repeated_sentences_penalty': return ['Derselbe Satz mehrmals', "−$p je Wiederholung"];
    }
    return [$key, $p];
}

/**
 * Tabs "Alle · Bilder · Rangliste".
 */
function resultTabs($sessionId, $query, $active, $canSeeScores) {
    $tabs = ['search' => 'Alle', 'images' => 'Bilder'];
    if ($canSeeScores) {
        $tabs['ranking'] = 'Rangliste';
    }
    $html = '<nav class="tabs" aria-label="Ergebnisarten">';
    foreach ($tabs as $route => $label) {
        $class = $route === $active ? ' class="active" aria-current="page"' : '';
        $html .= '<a href="' . e(url($sessionId, $route, ['q' => $query])) . '"' . $class . '>' . $label . '</a>';
    }
    return $html . '</nav>';
}

/**
 * Article URL for results: carries the query along so the visit bar can link back.
 */
function resultUrl($sessionId, $article, $query) {
    return articleUrl($sessionId, $article, '', ['q' => $query]);
}

/**
 * Initial: "Ari Feuerwand" -> "A"
 */
function initial($name) {
    return mb_strtoupper(mb_substr(trim(decodeStored($name)), 0, 1)) ?: '?';
}

/**
 * Source links [1] [2] [3] for the overview box: the articles of the stored AI overview,
 * otherwise the current top results.
 */
function overviewSourceUrls($sessionId, $query, $ranked, $articles, $aiSummary) {
    $urls = [];
    if ($aiSummary) {
        foreach ($aiSummary['article_ids'] as $i => $id) {
            if (isset($articles[$id])) {
                $urls[$i + 1] = resultUrl($sessionId, $articles[$id], $query);
            }
        }
        return $urls;
    }
    foreach (array_slice($ranked, 0, OVERVIEW_SOURCES) as $i => $entry) {
        $urls[$i + 1] = resultUrl($sessionId, $entry['article'], $query);
    }
    return $urls;
}
