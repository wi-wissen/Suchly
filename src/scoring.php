<?php

/**
 * Search and ranking.
 *
 * A query is split into terms: every word is its own term, a phrase in quotes ("…") is one term.
 * Rules that depend on the search are calculated per term and added up.
 * Scores are calculated live on every search (a class has only ~30 articles).
 */

/**
 * Splits a query into lowercase terms, e.g. 'schule "im jahr 2050"' -> ['schule', 'im jahr 2050'].
 */
function parseQuery($query) {
    $query = mb_strtolower(trim((string) $query));
    $query = str_replace(['„', '“', '”', '»', '«'], '"', $query);
    $terms = [];

    // Phrases in quotes
    if (preg_match_all('/"([^"]+)"/u', $query, $matches)) {
        foreach ($matches[1] as $phrase) {
            $phrase = normalizeSpaces($phrase);
            if ($phrase !== '') {
                $terms[] = $phrase;
            }
        }
        $query = preg_replace('/"[^"]*"/u', ' ', $query);
    }

    // Single words (punctuation at the edges is removed)
    foreach (preg_split('/\s+/u', str_replace('"', ' ', $query)) as $word) {
        $word = preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}]+$/u', '', $word);
        if ($word !== '') {
            $terms[] = $word;
        }
    }

    return array_slice(array_values(array_unique($terms)), 0, 10);
}

function normalizeSpaces($text) {
    return trim(preg_replace('/\s+/u', ' ', (string) $text));
}

/**
 * Lowercase plain text of an article, prepared for counting.
 */
function searchableText($article) {
    return normalizeSpaces(mb_strtolower(plainText($article['body'] ?? '')));
}

function searchableTitle($article) {
    return normalizeSpaces(mb_strtolower(decodeStored($article['title'] ?? '')));
}

/**
 * Splits text into words (letters and digits, including umlauts).
 */
function splitWords($text) {
    return array_values(array_filter(preg_split('/[^\p{L}\p{N}]+/u', (string) $text), fn($w) => $w !== ''));
}

/**
 * Does the article contain at least one term in its title or text?
 */
function articleMatches($article, $terms) {
    if (empty($terms)) {
        return true;
    }
    $title = searchableTitle($article);
    $text = searchableText($article);
    foreach ($terms as $term) {
        if (mb_strpos($title, $term) !== false || mb_strpos($text, $term) !== false) {
            return true;
        }
    }
    return false;
}

/**
 * Counts how many words contain the term (for phrases: how often the phrase occurs).
 */
function countTermWords($words, $text, $term) {
    if (mb_strpos($term, ' ') !== false) {
        return mb_substr_count($text, $term);
    }
    $count = 0;
    foreach ($words as $word) {
        if (mb_strpos($word, $term) !== false) {
            $count++;
        }
    }
    return $count;
}

/**
 * Keyword stuffing: the term several times in a row, e.g. "Drache Drache Drache".
 * Returns the number of repetitions (each repetition after the first counts).
 */
function countKeywordStuffing($text, $term) {
    $pattern = '/(?:' . preg_quote($term, '/') . '\p{L}*[^\p{L}\p{N}]*){2,}/u';
    $repetitions = 0;
    if (preg_match_all($pattern, $text, $matches)) {
        foreach ($matches[0] as $match) {
            $count = mb_substr_count($match, $term);
            if ($count >= 2) {
                $repetitions += $count - 1;
            }
        }
    }
    return $repetitions;
}

/**
 * Counts sentences that appear more than once (only sentences with at least 3 words).
 */
function countRepeatedSentences($article) {
    $seen = [];
    $repeated = 0;
    foreach (splitSentences(plainText($article['body'] ?? '')) as $sentence) {
        $key = implode(' ', splitWords(mb_strtolower($sentence)));
        if (count(explode(' ', $key)) < 3) {
            continue;
        }
        if (isset($seen[$key])) {
            $repeated++;
        }
        $seen[$key] = true;
    }
    return $repeated;
}

/**
 * Calculates the score of one article for the given terms.
 *
 * Returns:
 *   total   – sum of all points
 *   terms   – per term: found (bool), items (list of rule lines), subtotal
 *   general – rule lines that do not depend on the search (image, links, length, repeated sentences)
 *   missing – terms that do not occur in the article
 *   penalty – sum of all spam deductions (negative or 0)
 *
 * A rule line: ['rule' => key, 'label' => German label, 'detail' => text, 'points' => number]
 */
function calculateScore($article, $terms, $rules, $allArticles, $firstRoundScores = null) {
    $title = searchableTitle($article);
    $text = searchableText($article);
    $words = splitWords($text);
    $totalWords = count($words);

    $result = ['total' => 0, 'terms' => [], 'general' => [], 'missing' => [], 'penalty' => 0];

    foreach ($terms as $term) {
        $items = [];
        $inTitle = mb_strpos($title, $term) !== false;
        $count = mb_substr_count($text, $term);

        if ($rules['title_match']['enabled']) {
            $items[] = line('title_match', 'Überschrift', $inTitle ? '✓' : '–', $inTitle ? $rules['title_match']['points'] : 0);
        }

        if ($rules['keyword_in_text']['enabled']) {
            $max = (int) ($rules['keyword_in_text']['max_count'] ?? 0);
            $counted = $max > 0 ? min($count, $max) : $count;
            $detail = $counted . ' × ' . formatPoints($rules['keyword_in_text']['points']);
            if ($counted < $count) {
                $detail = $count . '×, zählt nur ' . $detail;
            }
            $items[] = line('keyword_in_text', 'Text', $detail, $counted * $rules['keyword_in_text']['points']);
        }

        $termWords = countTermWords($words, $text, $term);
        $share = $totalWords > 0 ? $termWords / $totalWords : 0;

        if ($rules['keyword_density']['enabled']) {
            $items[] = line('keyword_density', 'Keyword-Dichte', formatPercent($share), round($share * $rules['keyword_density']['points'], 1));
        }

        if ($rules['keyword_stuffing_penalty']['enabled']) {
            $repetitions = countKeywordStuffing($text, $term);
            if ($repetitions > 0) {
                $items[] = line('keyword_stuffing_penalty', 'Spam', $repetitions . ' × hintereinander', -$repetitions * $rules['keyword_stuffing_penalty']['points']);
            }
        }

        if ($rules['keyword_share_penalty']['enabled']) {
            $threshold = (float) $rules['keyword_share_penalty']['threshold'];
            if ($share * 100 > $threshold) {
                $items[] = line('keyword_share_penalty', 'Spam', formatPercent($share) . ' Suchwörter (erlaubt ' . formatPoints($threshold) . ' %)', -$rules['keyword_share_penalty']['points']);
            }
        }

        $found = $inTitle || $count > 0;
        if (!$found) {
            $result['missing'][] = $term;
        }

        $subtotal = array_sum(array_column($items, 'points'));
        $result['terms'][$term] = ['found' => $found, 'items' => $items, 'subtotal' => $subtotal];
    }

    // Rules that do not depend on the search.
    $general = [];

    if ($rules['has_image']['enabled']) {
        $hasImage = !empty($article['image_url']);
        $general[] = line('has_image', 'Bild', $hasImage ? '✓' : '–', $hasImage ? $rules['has_image']['points'] : 0);
    }

    if ($rules['outgoing_links']['enabled']) {
        $n = count($article['outgoing_links'] ?? []);
        $general[] = line('outgoing_links', 'Verweist auf andere', $n . ' × ' . formatPoints($rules['outgoing_links']['points']), $n * $rules['outgoing_links']['points']);
    }

    if ($rules['incoming_links']['enabled']) {
        $n = count(incomingLinks($article['id'], $allArticles));
        $general[] = line('incoming_links', 'Andere verweisen hierher', $n . ' × ' . formatPoints($rules['incoming_links']['points']), $n * $rules['incoming_links']['points']);
    }

    if ($rules['weighted_incoming_links']['enabled'] && $firstRoundScores !== null) {
        $sum = 0;
        foreach (incomingLinks($article['id'], $allArticles) as $linkingId) {
            $sum += max(0, $firstRoundScores[$linkingId] ?? 0);
        }
        $factor = $rules['weighted_incoming_links']['points'];
        $general[] = line('weighted_incoming_links', 'Gewichtete Verweise', formatPoints($factor) . ' % von ' . formatPoints($sum), round($sum * $factor / 100, 1));
    }

    if ($rules['optimal_length']['enabled']) {
        $target = (int) $rules['optimal_length']['target'];
        $points = max(0, $rules['optimal_length']['points'] - abs($totalWords - $target) * 0.1);
        $general[] = line('optimal_length', 'Textlänge', $totalWords . ' Wörter (Ziel ' . $target . ')', round($points, 1));
    }

    if ($rules['repeated_sentences_penalty']['enabled']) {
        $n = countRepeatedSentences($article);
        if ($n > 0) {
            $general[] = line('repeated_sentences_penalty', 'Spam: wiederholte Sätze', $n . ' ×', -$n * $rules['repeated_sentences_penalty']['points']);
        }
    }

    $result['general'] = $general;

    $all = $general;
    foreach ($result['terms'] as $termResult) {
        $all = array_merge($all, $termResult['items']);
    }
    $result['total'] = round(array_sum(array_column($all, 'points')), 1);
    $result['penalty'] = array_sum(array_filter(array_column($all, 'points'), fn($p) => $p < 0));

    return $result;
}

function line($rule, $label, $detail, $points) {
    return ['rule' => $rule, 'label' => $label, 'detail' => $detail, 'points' => $points];
}

/**
 * 12.5 -> "12,5", 10.0 -> "10"
 */
function formatPoints($points) {
    $points = round((float) $points, 1);
    return str_replace('.', ',', (string) ($points == (int) $points ? (int) $points : $points));
}

function formatPercent($share) {
    return formatPoints(round($share * 100, 1)) . ' %';
}

/**
 * Ranks all matching articles of a class for the given terms.
 * Two rounds: weighted links need the scores of the linking articles first.
 *
 * Returns a list of ['article' => …, 'score' => …, 'breakdown' => …, 'rank' => n], best first.
 */
function rankArticles($session, $terms, $articles = null) {
    $articles = $articles ?? loadArticles($session['id']);
    $rules = $session['scoring_rules'];

    $firstRound = [];
    if ($rules['weighted_incoming_links']['enabled']) {
        foreach ($articles as $id => $article) {
            $firstRound[$id] = calculateScore($article, $terms, $rules, $articles)['total'];
        }
    }

    $ranked = [];
    foreach ($articles as $article) {
        if (!articleMatches($article, $terms)) {
            continue;
        }
        $breakdown = calculateScore($article, $terms, $rules, $articles, $firstRound ?: null);
        $ranked[] = ['article' => $article, 'score' => $breakdown['total'], 'breakdown' => $breakdown];
    }

    // Highest score first; equal scores: alphabetical by title, so the order is stable.
    usort($ranked, fn($a, $b) => [$b['score'], $a['article']['title']] <=> [$a['score'], $b['article']['title']]);

    foreach ($ranked as $i => $entry) {
        $ranked[$i]['rank'] = $i + 1;
    }

    return $ranked;
}

/**
 * Short hints for the ranking panel: what would bring this article further up?
 */
function rankingTips($entry, $ranked, $rules) {
    $tips = [];
    $breakdown = $entry['breakdown'];

    if ($entry['rank'] > 1) {
        $gap = $ranked[0]['score'] - $entry['score'];
        $tips[] = $gap > 0
            ? 'Bis Platz 1 fehlen ' . formatPoints($gap) . ' Punkte.'
            : 'Gleich viele Punkte wie Platz 1. Bei Gleichstand entscheidet das Alphabet.';
    } else {
        $tips[] = 'Dieser Artikel steht auf Platz 1.';
    }

    if ($rules['title_match']['enabled']) {
        foreach ($breakdown['terms'] as $term => $termResult) {
            foreach ($termResult['items'] as $item) {
                if ($item['rule'] === 'title_match' && $item['points'] == 0) {
                    $tips[] = '„' . $term . '“ in der Überschrift brächte schon ' . formatPoints($rules['title_match']['points']) . ' Punkte.';
                    break 2;
                }
            }
        }
    }

    if ($rules['has_image']['enabled'] && empty($entry['article']['image_url'])) {
        $tips[] = 'Ein Titelbild brächte ' . formatPoints($rules['has_image']['points']) . ' Punkte.';
    }

    if ($breakdown['penalty'] < 0) {
        $withoutPenalty = $entry['score'] - $breakdown['penalty'];
        $rankWithout = 1;
        foreach ($ranked as $other) {
            if ($other['article']['id'] !== $entry['article']['id'] && $other['score'] > $withoutPenalty) {
                $rankWithout++;
            }
        }
        $tips[] = 'Ohne Spam-Filter stünde der Artikel auf Platz ' . $rankWithout . ' (' . formatPoints($withoutPenalty) . ' Punkte).';
    }

    return array_slice($tips, 0, 3);
}

/**
 * German labels of all rules, in the order of the teacher settings.
 */
function ruleLabels() {
    return [
        'title_match' => 'Suchwort in Überschrift',
        'keyword_in_text' => 'Suchwort im Text',
        'keyword_density' => 'Keyword-Dichte',
        'has_image' => 'Bild vorhanden',
        'optimal_length' => 'Optimale Textlänge',
        'outgoing_links' => 'Ausgehende Verweise',
        'incoming_links' => 'Eingehende Verweise',
        'weighted_incoming_links' => 'Gewichtete Verweise',
        'keyword_stuffing_penalty' => 'Suchwort-Spam-Strafe',
        'keyword_share_penalty' => 'Zu viele Suchwörter',
        'repeated_sentences_penalty' => 'Wiederholte Sätze',
    ];
}

/**
 * Short column titles for the ranking table.
 */
function ruleShortLabels() {
    return [
        'title_match' => 'Überschrift',
        'keyword_in_text' => 'Text',
        'keyword_density' => 'Dichte',
        'has_image' => 'Bild',
        'optimal_length' => 'Länge',
        'outgoing_links' => 'Verweist',
        'incoming_links' => 'Verwiesen',
        'weighted_incoming_links' => 'Gewichtet',
        'keyword_stuffing_penalty' => 'Spam',
        'keyword_share_penalty' => 'Zu viele',
        'repeated_sentences_penalty' => 'Wiederh.',
    ];
}

/**
 * Sums the points of one rule over all terms (for the ranking table).
 */
function pointsByRule($breakdown) {
    $sums = [];
    $lines = $breakdown['general'];
    foreach ($breakdown['terms'] as $termResult) {
        $lines = array_merge($lines, $termResult['items']);
    }
    foreach ($lines as $line) {
        $sums[$line['rule']] = ($sums[$line['rule']] ?? 0) + $line['points'];
    }
    return $sums;
}
