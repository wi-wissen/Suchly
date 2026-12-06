<?php

/**
 * Overview above the results.
 *
 * 1. Sentence collector ("Satz-Sammler"), always on and free:
 *    from each of the 3 best results the sentence with the most search words is taken.
 * 2. Optional real AI via an OpenAI-compatible API (AI_BASE_URL, AI_API_KEY, AI_MODEL in config.php).
 *    Only the teacher can create a summary; it is stored per query so it costs only once.
 */

const OVERVIEW_SOURCES = 3;

/**
 * Returns a list of ['number' => 1, 'text' => sentence, 'article' => article].
 */
function collectSentences($ranked, $terms) {
    $sentences = [];
    foreach (array_slice($ranked, 0, OVERVIEW_SOURCES) as $i => $entry) {
        $best = null;
        $bestHits = 0;
        foreach (splitSentences(plainText($entry['article']['body'])) as $sentence) {
            $lower = mb_strtolower($sentence);
            $hits = 0;
            foreach ($terms as $term) {
                $hits += mb_substr_count($lower, $term);
            }
            if ($hits > $bestHits) {
                $best = $sentence;
                $bestHits = $hits;
            }
        }
        if ($best !== null) {
            if (mb_strlen($best) > 220) {
                $best = rtrim(mb_substr($best, 0, 217)) . '…';
            }
            $sentences[] = ['number' => $i + 1, 'text' => $best, 'article' => $entry['article']];
        }
    }
    return $sentences;
}

/**
 * All sentences of an article with the number of search words in each (for the explanation page).
 */
function sentenceHits($article, $terms) {
    $list = [];
    foreach (splitSentences(plainText($article['body'])) as $sentence) {
        $lower = mb_strtolower($sentence);
        $hits = 0;
        foreach ($terms as $term) {
            $hits += mb_substr_count($lower, $term);
        }
        $list[] = ['text' => $sentence, 'hits' => $hits];
    }
    return $list;
}

function aiConfigured() {
    return defined('AI_BASE_URL') && AI_BASE_URL !== '' && defined('AI_MODEL') && AI_MODEL !== '';
}

function aiDailyLimit() {
    return defined('AI_DAILY_LIMIT') ? (int) AI_DAILY_LIMIT : 5;
}

/**
 * Key under which a summary is stored: the sorted terms.
 */
function summaryKey($terms) {
    sort($terms);
    return implode(' ', $terms);
}

function getStoredSummary($session, $terms) {
    return $session['ai']['summaries'][summaryKey($terms)] ?? null;
}

/**
 * How many AI summaries the teacher can still create today.
 */
function aiRemainingToday($session) {
    $used = ($session['ai']['day'] ?? '') === date('Y-m-d') ? (int) $session['ai']['used_today'] : 0;
    return max(0, aiDailyLimit() - $used);
}

/**
 * The fixed instruction for the AI. It is shown to the class on the "Wie ist das entstanden?" page.
 */
function aiPrompt($query) {
    return "Fasse die drei Artikel in höchstens 3 Sätzen zusammen.\n"
        . "Beantworte damit die Suche „{$query}“.\n"
        . "Schreibe einfach, für Kinder der 7. Klasse.\n"
        . "Benutze nur, was in den Artikeln steht.\n"
        . "Markiere, aus welchem Artikel etwas stammt: [1], [2], [3].";
}

/**
 * Replaces author names by "Person A", "Person B", … before anything is sent to the AI.
 */
function anonymizeText($text, $authors) {
    foreach ($authors as $i => $author) {
        $placeholder = 'Person ' . chr(65 + $i);
        $names = array_filter(preg_split('/\s+/', $author), fn($n) => mb_strlen($n) > 2 && !in_array($n, ['Dr.', 'Prof.'], true));
        $text = str_ireplace($author, $placeholder, $text);
        foreach ($names as $name) {
            $text = preg_replace('/\b' . preg_quote($name, '/') . '\b/iu', $placeholder, $text);
        }
    }
    return $text;
}

/**
 * Builds the anonymized source texts for the AI.
 */
function aiSources($ranked, $authors) {
    $sources = [];
    foreach (array_slice($ranked, 0, OVERVIEW_SOURCES) as $i => $entry) {
        $article = $entry['article'];
        $text = decodeStored($article['title']) . "\n" . plainText($article['body']);
        $text = mb_substr(anonymizeText($text, $authors), 0, 2500);
        $sources[] = '[' . ($i + 1) . "]\n" . $text;
    }
    return implode("\n\n", $sources);
}

/**
 * Creates an AI summary for the query and stores it in the class.
 * Throws an Exception with a German message on failure.
 */
function createAiSummary($sessionId, $query, $terms, $ranked) {
    if (!aiConfigured()) {
        throw new Exception('Die KI ist nicht eingerichtet.');
    }
    $session = loadSession($sessionId);
    if (aiRemainingToday($session) <= 0) {
        throw new Exception('Für heute sind keine KI-Übersichten mehr übrig.');
    }
    if (count($ranked) === 0) {
        throw new Exception('Zu dieser Suche gibt es keine Treffer.');
    }

    $authors = array_values(array_unique(array_map(fn($a) => decodeStored($a['author']), loadArticles($sessionId))));
    $prompt = aiPrompt($query);
    $sources = aiSources($ranked, $authors);

    $payload = [
        'model' => AI_MODEL,
        'messages' => [
            ['role' => 'system', 'content' => $prompt],
            ['role' => 'user', 'content' => $sources],
        ],
        'max_tokens' => 300,
        'temperature' => 0.3,
    ];

    $ch = curl_init(rtrim(AI_BASE_URL, '/') . '/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . (defined('AI_API_KEY') ? AI_API_KEY : ''),
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string) $response, true);
    $text = trim($data['choices'][0]['message']['content'] ?? '');
    if ($status !== 200 || $text === '') {
        error_log("AI summary failed ($status): " . substr((string) $response, 0, 300));
        throw new Exception('Die KI hat nicht geantwortet. Bitte später noch einmal versuchen.');
    }

    $session = loadSession($sessionId);
    if (($session['ai']['day'] ?? '') !== date('Y-m-d')) {
        $session['ai']['day'] = date('Y-m-d');
        $session['ai']['used_today'] = 0;
    }
    $session['ai']['used_today']++;
    $session['ai']['summaries'][summaryKey($terms)] = [
        'query' => $query,
        'text' => strip_tags($text),
        'article_ids' => array_map(fn($e) => $e['article']['id'], array_slice($ranked, 0, OVERVIEW_SOURCES)),
        'prompt' => $prompt,
        'sources' => $sources,
        'model' => AI_MODEL,
        'created_at' => date('c'),
    ];
    saveSession($sessionId, $session);
}

/**
 * Renders "[1]" etc. in a summary as links to the source articles.
 */
function renderCitations($text, $sourceUrls) {
    return preg_replace_callback('/\[(\d)\]/', function ($m) use ($sourceUrls) {
        $url = $sourceUrls[(int) $m[1]] ?? null;
        return $url ? '<a class="cite" href="' . e($url) . '">' . $m[1] . '</a>' : '';
    }, e($text));
}
