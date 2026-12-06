<?php

/**
 * Unsplash proxy, included by index.php for /api/unsplash.
 * The access key stays on the server.
 *
 *   GET /api/unsplash?q=drache          search photos (returns a small JSON list)
 *   GET /api/unsplash?download=<url>    tells Unsplash a photo was chosen (required by their guidelines)
 */

if (!defined('VIEWS')) {
    http_response_code(403);
    exit;
}

header('Content-Type: application/json');

if (!defined('UNSPLASH_ACCESS_KEY') || UNSPLASH_ACCESS_KEY === '' || UNSPLASH_ACCESS_KEY === 'YOUR_ACCESS_KEY') {
    http_response_code(503);
    echo json_encode(['error' => 'Unsplash ist nicht eingerichtet.']);
    exit;
}

/**
 * GET request to the Unsplash API. Returns [status, decoded JSON].
 */
function unsplashGet($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Accept-Version: v1', 'Authorization: Client-ID ' . UNSPLASH_ACCESS_KEY],
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    $caPath = __DIR__ . '/../cacert.pem';
    if (file_exists($caPath)) {
        curl_setopt($ch, CURLOPT_CAINFO, $caPath);
    }
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if (curl_errno($ch)) {
        error_log('Unsplash cURL error: ' . curl_error($ch));
    }
    curl_close($ch);
    return [$status, json_decode((string) $response, true)];
}

// Download tracking: only URLs of the Unsplash API are allowed.
if (isset($_GET['download'])) {
    $download = (string) $_GET['download'];
    if (!preg_match('#^https://api\.unsplash\.com/photos/[A-Za-z0-9_-]+/download#', $download)) {
        http_response_code(400);
        echo json_encode(['error' => 'Ungültige Adresse.']);
        exit;
    }
    [$status] = unsplashGet($download);
    echo json_encode(['ok' => $status === 200]);
    exit;
}

$query = trim((string) ($_GET['q'] ?? ''));
if ($query === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Suchbegriff fehlt.']);
    exit;
}

[$status, $data] = unsplashGet('https://api.unsplash.com/search/photos?' . http_build_query([
    'query' => mb_substr($query, 0, 60),
    'per_page' => 12,
    'content_filter' => 'high',
]));

if ($status !== 200 || !is_array($data)) {
    http_response_code(502);
    echo json_encode(['error' => 'Unsplash antwortet gerade nicht.']);
    exit;
}

// Only what the editor needs.
$results = array_map(fn($photo) => [
    'id' => $photo['id'],
    'thumb' => $photo['urls']['small'] ?? '',
    'url' => $photo['urls']['regular'] ?? '',
    'alt' => $photo['alt_description'] ?? '',
    'author' => $photo['user']['name'] ?? '',
    'author_url' => ($photo['user']['links']['html'] ?? '') . '?utm_source=suchly&utm_medium=referral',
    'download' => $photo['links']['download_location'] ?? '',
], $data['results'] ?? []);

echo json_encode(['results' => $results]);
