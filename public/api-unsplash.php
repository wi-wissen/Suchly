<?php
// Unsplash API Endpoint
session_start();

require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if (!defined('UNSPLASH_ACCESS_KEY') || empty(UNSPLASH_ACCESS_KEY)) {
    http_response_code(500);
    echo json_encode(['error' => 'Unsplash API not configured']);
    exit;
}

$query = $_GET['q'] ?? '';

if (empty($query)) {
    http_response_code(400);
    echo json_encode(['error' => 'Query parameter missing']);
    exit;
}

$url = 'https://api.unsplash.com/search/photos?' . http_build_query([
    'query' => $query,
    'per_page' => 12,
    'client_id' => UNSPLASH_ACCESS_KEY
]);

// Debug-Log
error_log("Unsplash API Request: $url");

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept-Version: v1'
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

// SSL-Zertifikat-Handling
// Option 1: CA-Bundle verwenden (empfohlen für Production)
$caPath = __DIR__ . '/../cacert.pem';
if (file_exists($caPath)) {
    curl_setopt($ch, CURLOPT_CAINFO, $caPath);
    error_log("Using CA bundle: $caPath");
} else {
    // Option 2: Für Entwicklung - SSL-Verifikation deaktivieren (NICHT für Production!)
    if (defined('DEVELOPMENT_MODE') && DEVELOPMENT_MODE) {
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        error_log("WARNING: SSL verification disabled (development mode)");
    } else {
        error_log("WARNING: CA bundle not found at $caPath - you may encounter SSL errors");
    }
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
$curlErrno = curl_errno($ch);
curl_close($ch);

// Debug-Logging
error_log("Unsplash API Response Code: $httpCode");
if ($curlErrno) {
    error_log("cURL Error ($curlErrno): $curlError");
}
if ($response) {
    error_log("Unsplash API Response (first 200 chars): " . substr($response, 0, 200));
}

if ($curlErrno) {
    http_response_code(500);
    echo json_encode([
        'error' => 'cURL error',
        'message' => $curlError,
        'code' => $curlErrno
    ]);
    exit;
}

if ($httpCode !== 200) {
    http_response_code($httpCode);
    
    // Versuche Unsplash-Fehlermeldung zu parsen
    $errorData = json_decode($response, true);
    $errorMessage = $errorData['errors'][0] ?? 'Unknown Unsplash API error';
    
    error_log("Unsplash API Error ($httpCode): " . ($errorData ? json_encode($errorData) : $response));
    
    echo json_encode([
        'error' => 'Unsplash API error',
        'http_code' => $httpCode,
        'message' => $errorMessage,
        'details' => $errorData
    ]);
    exit;
}

echo $response;
