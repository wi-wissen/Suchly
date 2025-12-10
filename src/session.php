<?php

/**
 * Lädt Session-Daten
 */
function loadSession($sessionId) {
    $filepath = __DIR__ . "/../data/$sessionId/session.json";
    
    if (!file_exists($filepath)) {
        return null;
    }
    
    return json_decode(file_get_contents($filepath), true);
}

/**
 * Speichert Session-Daten
 */
function saveSession($sessionId, $data) {
    $dir = __DIR__ . "/../data/$sessionId";
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $filepath = "$dir/session.json";
    file_put_contents($filepath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * Erstellt neue Session
 */
function createSession($searchTerm, $captchaToken = null) {
    // TODO: FriendlyCaptcha validieren
    // if (!validateFriendlyCaptcha($captchaToken)) {
    //     return false;
    // }
    
    $sessionId = generateChildFriendlySlug(5);
    
    // Prüfen ob Session-ID bereits existiert
    while (loadSession($sessionId) !== null) {
        $sessionId = generateChildFriendlySlug(5);
    }
    
    $adminToken = generateChildFriendlySlug(10);
    
    $data = [
        'id' => $sessionId,
        'created_at' => date('c'),
        'admin_token' => $adminToken,
        'search_term' => $searchTerm,
        'scoring_rules' => getDefaultScoringRules()
    ];
    
    saveSession($sessionId, $data);
    
    return ['session_id' => $sessionId, 'admin_token' => $adminToken];
}

/**
 * Admin-Login
 */
function adminLogin($sessionId, $adminToken) {
    $session = loadSession($sessionId);
    
    if ($session && $session['admin_token'] === $adminToken) {
        $_SESSION['admin_sessions'][$sessionId] = true;
        return true;
    }
    
    return false;
}

/**
 * Prüft ob User Admin ist
 */
function isAdmin($sessionId) {
    return isset($_SESSION['admin_sessions'][$sessionId]) && 
           $_SESSION['admin_sessions'][$sessionId] === true;
}

/**
 * Prüft ob Session schreibgeschützt ist (Demo-Session)
 */
function isReadOnlySession($sessionId) {
    return $sessionId === 'suche';
}

/**
 * Admin-Logout
 */
function adminLogout($sessionId) {
    if (isset($_SESSION['admin_sessions'][$sessionId])) {
        unset($_SESSION['admin_sessions'][$sessionId]);
    }
}

/**
 * Aktualisiert Scoring-Rules
 */
function updateScoringRules($sessionId, $rules) {
    $session = loadSession($sessionId);
    if (!$session) return false;
    
    $session['scoring_rules'] = $rules;
    saveSession($sessionId, $session);
    
    return true;
}

/**
 * Löscht alte Sessions (Cronjob-Funktion)
 * Löscht alle Sessions, die älter als 24 Stunden sind
 */
function cleanupOldSessions() {
    $dataDir = __DIR__ . "/../data";
    $dirs = scandir($dataDir);
    
    foreach ($dirs as $dir) {
        if ($dir === '.' || $dir === '..' || $dir === 'suche') continue;
        
        $sessionFile = "$dataDir/$dir/session.json";
        if (!file_exists($sessionFile)) continue;
        
        $session = json_decode(file_get_contents($sessionFile), true);
        $createdAt = strtotime($session['created_at']);
        
        // Älter als 24 Stunden?
        if (time() - $createdAt > 86400) {
            // Komplettes Verzeichnis löschen
            deleteDirectory("$dataDir/$dir");
        }
    }
}

/**
 * Löscht Verzeichnis rekursiv
 */
function deleteDirectory($dir) {
    if (!is_dir($dir)) return;
    
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = "$dir/$file";
        is_dir($path) ? deleteDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

/**
 * Validiert FriendlyCaptcha Token
 */
function validateFriendlyCaptcha($token) {
    if (!defined('FRIENDLYCAPTCHA_SECRET')) {
        return true; // Fallback wenn nicht konfiguriert
    }
    
    $response = file_get_contents('https://api.friendlycaptcha.com/api/v1/siteverify', false, stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/json',
            'content' => json_encode([
                'solution' => $token,
                'secret' => FRIENDLYCAPTCHA_SECRET,
                'sitekey' => FRIENDLYCAPTCHA_SITEKEY
            ])
        ]
    ]));
    
    $result = json_decode($response, true);
    return isset($result['success']) && $result['success'] === true;
}

/**
 * Standard-Scoring-Regeln
 */
function getDefaultScoringRules() {
    return [
        'title_match' => ['points' => 10, 'enabled' => true],
        'keyword_in_text' => ['points' => 2, 'enabled' => true],
        'has_image' => ['points' => 5, 'enabled' => true],
        'outgoing_links' => ['points' => 3, 'enabled' => false],
        'incoming_links' => ['points' => 5, 'enabled' => false],
        'weighted_incoming_links' => ['points' => 10, 'enabled' => false], // Faktor in % vom Score des verlinkenden Artikels
        'keyword_density' => ['points' => 50, 'enabled' => false],
        'optimal_length' => ['points' => 10, 'enabled' => false, 'target' => 500], // Ziellänge in Wörtern
        'keyword_stuffing_penalty' => ['points' => 50, 'enabled' => false], // Strafpunkte pro Vorkommnis
    ];
}
