<?php

/**
 * Classes ("sessions"): one folder per class in data/<sessionId>/ with a session.json.
 * The demo class "suche" is read-only and is never cleaned up.
 */

const DEMO_SESSION_ID = 'suche';

/**
 * Class codes are 5 characters; the demo uses the fixed id "suche".
 */
function isValidSessionId($sessionId) {
    return is_string($sessionId) && preg_match('/^[a-z0-9]{5}$/', $sessionId) === 1;
}

function sessionDir($sessionId) {
    return __DIR__ . "/../data/$sessionId";
}

/**
 * Loads a class with all settings filled up with defaults. Returns null if it does not exist.
 */
function loadSession($sessionId) {
    if (!isValidSessionId($sessionId)) {
        return null;
    }
    $filepath = sessionDir($sessionId) . '/session.json';
    if (!file_exists($filepath)) {
        return null;
    }

    $data = json_decode(file_get_contents($filepath), true);
    if (!is_array($data)) {
        return null;
    }

    return normalizeSession($sessionId, $data);
}

/**
 * Fills in settings that older session.json files do not have yet.
 * Existing values are never removed.
 */
function normalizeSession($sessionId, $data) {
    $data['id'] = $sessionId;

    // "search_term" is the old name of the class topic and the default search.
    $legacyTerm = $data['search_term'] ?? '';
    $data['topic'] = $data['topic'] ?? $legacyTerm;
    $data['default_query'] = $data['default_query'] ?? mb_strtolower($legacyTerm);

    $data['show_scores'] = (bool) ($data['show_scores'] ?? false);
    $data['scoring_rules'] = mergeRules(getDefaultScoringRules(), $data['scoring_rules'] ?? []);
    $data['checklist'] = array_merge(getDefaultChecklist(), $data['checklist'] ?? []);
    $data['ads'] = array_merge(getDefaultAdSettings(), $data['ads'] ?? []);
    $data['ai'] = array_merge(['enabled' => false, 'used_today' => 0, 'day' => '', 'summaries' => []], $data['ai'] ?? []);

    return $data;
}

/**
 * Merges stored rules into the defaults, rule by rule and setting by setting.
 */
function mergeRules($defaults, $stored) {
    foreach ($stored as $key => $rule) {
        if (isset($defaults[$key]) && is_array($rule)) {
            $defaults[$key] = array_merge($defaults[$key], $rule);
        }
    }
    return $defaults;
}

function saveSession($sessionId, $data) {
    $dir = sessionDir($sessionId);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents("$dir/session.json", json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * Creates a new class for a topic. The teacher is logged in right away.
 */
function createSession($topic) {
    $topic = trim(strip_tags((string) $topic));
    $topic = mb_substr($topic, 0, 60);

    do {
        $sessionId = generateChildFriendlySlug(5);
    } while (file_exists(sessionDir($sessionId)) || $sessionId === DEMO_SESSION_ID);

    $adminToken = generateChildFriendlySlug(10);

    $data = [
        'id' => $sessionId,
        'created_at' => date('c'),
        'admin_token' => $adminToken,
        'search_term' => $topic,
        'topic' => $topic,
        'default_query' => mb_strtolower($topic),
        'show_scores' => false,
        'scoring_rules' => getDefaultScoringRules(),
        'checklist' => getDefaultChecklist(),
        'ads' => getDefaultAdSettings(),
    ];

    saveSession($sessionId, $data);
    $_SESSION['admin_sessions'][$sessionId] = true;

    return ['session_id' => $sessionId, 'admin_token' => $adminToken];
}

function adminLogin($sessionId, $adminToken) {
    $session = loadSession($sessionId);
    if ($session && hash_equals((string) $session['admin_token'], trim((string) $adminToken))) {
        $_SESSION['admin_sessions'][$sessionId] = true;
        return true;
    }
    return false;
}

function isAdmin($sessionId) {
    return ($_SESSION['admin_sessions'][$sessionId] ?? false) === true;
}

function adminLogout($sessionId) {
    unset($_SESSION['admin_sessions'][$sessionId]);
}

/**
 * The demo class can be viewed (also the teacher area) but not changed.
 */
function isReadOnlySession($sessionId) {
    return $sessionId === DEMO_SESSION_ID;
}

/**
 * Deletes all classes older than 24 hours (run nightly by cleanup.php).
 */
function cleanupOldSessions() {
    $dataDir = __DIR__ . '/../data';
    foreach (scandir($dataDir) as $dir) {
        if ($dir === '.' || $dir === '..' || $dir === DEMO_SESSION_ID) {
            continue;
        }
        $sessionFile = "$dataDir/$dir/session.json";
        if (!file_exists($sessionFile)) {
            continue;
        }
        $session = json_decode(file_get_contents($sessionFile), true);
        $createdAt = strtotime($session['created_at'] ?? 'now');

        if (time() - $createdAt > 86400) {
            deleteDirectory("$dataDir/$dir");
            deleteDirectory(__DIR__ . "/../public/images/$dir");
        }
    }
}

function deleteDirectory($dir) {
    if (!is_dir($dir)) {
        return;
    }
    foreach (array_diff(scandir($dir), ['.', '..']) as $file) {
        $path = "$dir/$file";
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

/**
 * Validates a FriendlyCaptcha token (not used yet, see TODO in docs).
 */
function validateFriendlyCaptcha($token) {
    if (!defined('FRIENDLYCAPTCHA_SECRET')) {
        return true;
    }

    $response = file_get_contents('https://api.friendlycaptcha.com/api/v1/siteverify', false, stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode([
                'solution' => $token,
                'secret' => FRIENDLYCAPTCHA_SECRET,
                'sitekey' => FRIENDLYCAPTCHA_SITEKEY,
            ]),
        ],
    ]));

    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

/**
 * Default ranking rules. The first nine rules are the original ones and must stay.
 * "points" is the factor of each rule; some rules have one extra setting.
 */
function getDefaultScoringRules() {
    return [
        'title_match' => ['points' => 10, 'enabled' => true],
        'keyword_in_text' => ['points' => 2, 'enabled' => true, 'max_count' => 0], // max_count 0 = no limit
        'has_image' => ['points' => 5, 'enabled' => true],
        'outgoing_links' => ['points' => 3, 'enabled' => false],
        'incoming_links' => ['points' => 5, 'enabled' => false],
        'weighted_incoming_links' => ['points' => 10, 'enabled' => false], // % of the linking article's score
        'keyword_density' => ['points' => 50, 'enabled' => false],
        'optimal_length' => ['points' => 10, 'enabled' => false, 'target' => 500], // target in words
        'keyword_stuffing_penalty' => ['points' => 50, 'enabled' => false], // per repetition
        // Additional spam rules
        'keyword_share_penalty' => ['points' => 50, 'enabled' => false, 'threshold' => 5], // penalty above X % search words
        'repeated_sentences_penalty' => ['points' => 25, 'enabled' => false], // per repeated sentence
    ];
}

/**
 * Task checklist shown in the editor.
 */
function getDefaultChecklist() {
    return ['min_sentences' => 8, 'min_links' => 3];
}

/**
 * Ads ("Werbung") are off by default. Money is stored in cents.
 */
function getDefaultAdSettings() {
    return ['enabled' => false, 'budget' => 2000, 'max_per_search' => 2, 'price_preset' => 'hobby'];
}
