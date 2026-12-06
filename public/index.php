<?php

/**
 * Front controller: every request that is not a real file ends up here.
 *
 * Routes (all URLs are English, the interface is German):
 *   /                              landing page
 *   POST /create                   create a class
 *   /join?code=…                   go to a class
 *   /<class>                       class start page
 *   /<class>/created               class was created (teacher only)
 *   /<class>/search?q=…            results ("Alle")
 *   /<class>/images?q=…            images ("Bilder")
 *   /<class>/ranking?q=…           ranking table ("Rangliste", only if scores are released)
 *   /<class>/lucky?q=…             "Auf gut Glück!": opens the best article
 *   /<class>/overview?q=…          how the overview was made (POST: teacher creates AI summary)
 *   /<class>/new                   editor for a new article (POST saves)
 *   /<class>/<slug>-<id>           article as the kid's website
 *   /<class>/<slug>-<id>/edit      editor (POST saves)
 *   /<class>/ads                   the kid's ad (POST saves)
 *   /<class>/ad/<id>?q=…           click on an ad (charged) -> article
 *   /<class>/admin?tab=…           teacher area (class, rules, ads, overview, articles)
 *   POST /<class>/admin/login|logout|update|reset-ads
 *   POST /<class>/delete/<id>      teacher deletes an article
 */

session_start();

if (file_exists(__DIR__ . '/../config.php')) {
    require_once __DIR__ . '/../config.php';
}

require_once __DIR__ . '/../src/functions.php';
require_once __DIR__ . '/../src/session.php';
require_once __DIR__ . '/../src/article.php';
require_once __DIR__ . '/../src/scoring.php';
require_once __DIR__ . '/../src/ads.php';
require_once __DIR__ . '/../src/overview.php';
require_once __DIR__ . '/../src/view.php';

define('VIEWS', __DIR__ . '/../views');

/**
 * Renders a view with the given variables.
 */
function render($view, $vars = []) {
    extract($vars);
    require VIEWS . "/$view.php";
    exit;
}

/**
 * Answers the script on the results page with the finished overview box (JSON with HTML).
 */
function sendOverviewBox($context, $ranked, $aiSummary, $aiNotice) {
    extract($context);
    $session = loadSession($sessionId);
    $sentences = collectSentences($ranked, $terms);
    $sourceUrls = overviewSourceUrls($sessionId, $query, $ranked, $articles, $aiSummary);
    $aiPending = false;
    ob_start();
    require VIEWS . '/partials/overview-box.php';
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['html' => ob_get_clean()], JSON_UNESCAPED_UNICODE);
    exit;
}

function notFound($message = 'Diese Seite gibt es nicht.') {
    http_response_code(404);
    render('not-found', ['message' => $message]);
}

/**
 * Simple protection against forms sent from other websites.
 */
function csrfToken() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField() {
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function checkCsrf() {
    if (!hash_equals(csrfToken(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        render('not-found', ['message' => 'Das Formular ist abgelaufen. Bitte lade die Seite neu.']);
    }
}

// Path relative to the installation folder, e.g. "k7b2x/search".
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = trim(rawurldecode($path), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'POST') {
    checkCsrf();
}

// ---------------------------------------------------------------- global pages

if ($path === '') {
    render('home', ['error' => flash('error')]);
}

if ($path === 'create' && $method === 'POST') {
    $topic = trim($_POST['topic'] ?? '');
    if ($topic === '') {
        $_SESSION['error'] = 'Bitte gib ein Thema für deine Klasse ein.';
        redirect(baseUrl() . '/');
    }
    $created = createSession($topic);
    redirect(url($created['session_id'], 'created'));
}

if ($path === 'join') {
    $code = mb_strtolower(trim($_GET['code'] ?? ''));
    if (loadSession($code)) {
        redirect(url($code));
    }
    $_SESSION['error'] = 'Diesen Klassen-Code gibt es nicht (mehr). Klassen werden nachts automatisch gelöscht.';
    redirect(baseUrl() . '/');
}

if ($path === 'api/unsplash') {
    require __DIR__ . '/api-unsplash.php';
    exit;
}

// ---------------------------------------------------------------- class pages

$segments = explode('/', $path);
$sessionId = $segments[0];
$session = loadSession($sessionId);
if (!$session) {
    notFound('Diese Klasse gibt es nicht (mehr). Klassen werden nachts automatisch gelöscht.');
}

$route = implode('/', array_slice($segments, 1));
$isDemo = isReadOnlySession($sessionId);
$isAdmin = isAdmin($sessionId);
$articles = loadArticles($sessionId);
$userArticle = getUserArticle($sessionId);

// The query: given by the user, otherwise the class's default search.
$hasQuery = isset($_GET['q']) && trim($_GET['q']) !== '';
$query = $hasQuery ? trim(mb_substr($_GET['q'], 0, 120)) : $session['default_query'];
$terms = parseQuery($query);
$canSeeScores = $session['show_scores'] || $isAdmin;

$context = compact('session', 'sessionId', 'isDemo', 'isAdmin', 'articles', 'userArticle', 'query', 'terms', 'hasQuery', 'canSeeScores');
$context['flashError'] = flash('error');
$context['flashSuccess'] = flash('success');

switch (true) {
    case $route === '':
        render('class-home', $context);

    case $route === 'created':
        if (!$isAdmin) {
            redirect(url($sessionId));
        }
        render('created', $context);

    case $route === 'search':
    case $route === 'images':
    case $route === 'ranking':
        if ($route === 'ranking' && !$canSeeScores) {
            redirect(url($sessionId, 'search', ['q' => $query]));
        }
        $ranked = rankArticles($session, $terms, $articles);
        $context['ranked'] = $ranked;
        if ($route === 'search') {
            $ads = selectAds($session, $terms, $articles);
            recordImpressions($session, $ads, $userArticle['id'] ?? null);
            $context['ads'] = $ads;
            $context['sentences'] = collectSentences($ranked, $terms);
            $context['aiSummary'] = getStoredSummary($session, $terms);
            // When the AI is switched on, a teacher's search creates the AI overview once.
            // The page shows a placeholder at first; a script fetches the overview (see partials/overview-box.php).
            // It is stored, so the kids see the same answer when they search for these words.
            $context['aiNotice'] = '';
            $context['aiPending'] = false;
            if (!$context['aiSummary'] && $isAdmin && !$isDemo && aiEnabled($session) && !empty($ranked)) {
                if (aiRemainingToday($session) > 0) {
                    $context['aiPending'] = true;
                } else {
                    $context['aiNotice'] = 'Für heute sind keine KI-Übersichten mehr übrig.';
                }
            }
        }
        render($route, $context);

    case $route === 'lucky':
        $ranked = rankArticles($session, $terms, $articles);
        if (empty($ranked)) {
            redirect(url($sessionId, 'search', ['q' => $query]));
        }
        redirect(articleUrl($sessionId, $ranked[0]['article'], '', ['q' => $query]));

    case $route === 'overview':
        $ranked = rankArticles($session, $terms, $articles);
        if ($method === 'POST') {
            $async = ($_POST['back'] ?? '') === 'async';
            if (!$isAdmin || $isDemo) {
                if ($async) {
                    sendOverviewBox($context, $ranked, null, 'Nur die Lehrer:in kann eine KI-Übersicht erzeugen.');
                }
                redirect(url($sessionId, 'overview', ['q' => $query]));
            }
            // Called by the placeholder on the results page: answers with the finished box as HTML.
            if ($async) {
                try {
                    createAiSummary($sessionId, $query, $terms, $ranked);
                    sendOverviewBox($context, $ranked, getStoredSummary(loadSession($sessionId), $terms), '');
                } catch (Exception $ex) {
                    sendOverviewBox($context, $ranked, null, $ex->getMessage());
                }
            }
            try {
                createAiSummary($sessionId, $query, $terms, $ranked);
                $_SESSION['success'] = 'Die KI-Übersicht wurde erstellt.';
            } catch (Exception $ex) {
                $_SESSION['error'] = $ex->getMessage();
            }
            // "Neu erzeugen" in the overview box above the results leads back there.
            if (($_POST['back'] ?? '') === 'search') {
                redirect(url($sessionId, 'search', ['q' => $query]));
            }
            redirect(url($sessionId, 'overview', ['q' => $query, 'tab' => 'ai']));
        }
        $context['ranked'] = $ranked;
        $context['sentences'] = collectSentences($ranked, $terms);
        $context['aiSummary'] = getStoredSummary($session, $terms);
        render('overview', $context);

    case $route === 'new':
        if ($isDemo) {
            $_SESSION['error'] = 'In der Demo kann man keine Artikel schreiben. Lege eine eigene Klasse an!';
            redirect(url($sessionId));
        }
        if ($userArticle && !$isAdmin) {
            redirect(articleUrl($sessionId, $userArticle, 'edit'));
        }
        if ($method === 'POST') {
            try {
                $saved = saveArticle($sessionId, $_POST);
                $_SESSION['success'] = 'Gespeichert! So sieht deine Website jetzt aus.';
                redirect(articleUrl($sessionId, $saved));
            } catch (Exception $ex) {
                $context['formError'] = $ex->getMessage();
                $context['article'] = array_map(fn($v) => is_string($v) ? e($v) : $v, $_POST);
            }
        }
        render('editor', $context + ['article' => null, 'formError' => null]);

    case $route === 'ads':
        if (!$session['ads']['enabled'] || $isDemo) {
            redirect(url($sessionId));
        }
        if (!$userArticle) {
            $_SESSION['error'] = 'Schreib zuerst deinen Artikel, dann kannst du dafür werben.';
            redirect(url($sessionId, 'new'));
        }
        if ($method === 'POST') {
            try {
                saveAd($sessionId, $userArticle['id'], $_POST['terms'] ?? '', $_POST['bid'] ?? '', !empty($_POST['active']));
                $_SESSION['success'] = 'Deine Anzeige wurde gespeichert.';
            } catch (Exception $ex) {
                $_SESSION['error'] = $ex->getMessage();
            }
            redirect(url($sessionId, 'ads'));
        }
        $context['ad'] = getAd($sessionId, $userArticle['id']);
        render('ads', $context);

    case (bool) preg_match('#^ad/([a-z0-9]{5})$#', $route, $m):
        $article = $articles[$m[1]] ?? null;
        if (!$article) {
            notFound();
        }
        recordClick($session, $article['id'], $userArticle['id'] ?? null);
        redirect(articleUrl($sessionId, $article, '', ['q' => $query]));

    case $route === 'admin':
        if (!$isAdmin) {
            render('admin-login', $context);
        }
        $tab = in_array($_GET['tab'] ?? '', ['class', 'rules', 'ads', 'overview', 'articles'], true) ? $_GET['tab'] : 'class';
        $context['tab'] = $tab;
        if ($tab === 'rules') {
            $context['ranked'] = rankArticles($session, $terms, $articles);
        }
        if ($tab === 'ads') {
            $context['allAds'] = loadAds($sessionId);
        }
        render('admin', $context);

    case $route === 'admin/login' && $method === 'POST':
        if (adminLogin($sessionId, $_POST['token'] ?? '')) {
            redirect(url($sessionId, 'admin'));
        }
        $_SESSION['error'] = 'Der Lehrer:in-Code stimmt nicht.';
        redirect(url($sessionId, 'admin'));

    case $route === 'admin/logout' && $method === 'POST':
        adminLogout($sessionId);
        redirect(url($sessionId));

    case $route === 'admin/update' && $method === 'POST':
        if (!$isAdmin) {
            redirect(url($sessionId, 'admin'));
        }
        $tab = $_POST['tab'] ?? 'class';
        if ($isDemo) {
            $_SESSION['error'] = 'Die Demo kann nicht verändert werden.';
        } else {
            updateSettings($sessionId, $tab, $_POST);
            $_SESSION['success'] = 'Gespeichert.';
        }
        redirect(url($sessionId, 'admin', ['tab' => $tab]));

    case $route === 'admin/reset-ads' && $method === 'POST':
        if ($isAdmin && !$isDemo) {
            resetAdBudgets($sessionId);
            $_SESSION['success'] = 'Alle Werbebudgets sind wieder voll.';
        }
        redirect(url($sessionId, 'admin', ['tab' => 'ads']));

    case (bool) preg_match('#^delete/([a-z0-9]{5})$#', $route, $m) && $method === 'POST':
        if ($isAdmin && !$isDemo) {
            deleteArticle($sessionId, $m[1]);
            $_SESSION['success'] = 'Der Artikel wurde gelöscht.';
        }
        redirect(url($sessionId, 'admin', ['tab' => 'articles']));

    case (bool) preg_match('#^([a-z0-9-]*-)?([a-z0-9]{5})(/edit)?$#', $route, $m):
        $article = $articles[$m[2]] ?? null;
        if (!$article) {
            notFound('Diesen Artikel gibt es nicht (mehr).');
        }
        $isEdit = !empty($m[3]);

        if (!$isEdit) {
            // Old or wrong slug: go to the right address.
            if (($m[1] ?? '') . $m[2] !== $article['slug']) {
                redirect(articleUrl($sessionId, $article, '', $_GET));
            }
            $context['article'] = $article;
            $context['ranked'] = $canSeeScores ? rankArticles($session, $terms, $articles) : [];
            render('article', $context);
        }

        if (!canEditArticle($sessionId, $article)) {
            $_SESSION['error'] = $isDemo
                ? 'In der Demo kann man nichts bearbeiten.'
                : 'Du kannst nur deinen eigenen Artikel bearbeiten.';
            redirect(articleUrl($sessionId, $article));
        }
        $context['formError'] = null;
        if ($method === 'POST') {
            try {
                $saved = saveArticle($sessionId, $_POST, $article);
                $_SESSION['success'] = 'Gespeichert! So sieht deine Website jetzt aus.';
                redirect(articleUrl($sessionId, $saved));
            } catch (Exception $ex) {
                $context['formError'] = $ex->getMessage();
                $article = array_merge($article, array_map(fn($v) => is_string($v) ? e($v) : $v, $_POST));
            }
        }
        $context['article'] = $article;
        render('editor', $context);

    default:
        notFound();
}

/**
 * Saves one tab of the teacher area. Only known fields are taken over.
 */
function updateSettings($sessionId, $tab, $input) {
    $session = loadSession($sessionId);

    if ($tab === 'class') {
        $session['show_scores'] = !empty($input['show_scores']);
        $topic = trim(strip_tags($input['topic'] ?? ''));
        if ($topic !== '') {
            $session['topic'] = mb_substr($topic, 0, 60);
        }
        $defaultQuery = trim(strip_tags($input['default_query'] ?? ''));
        if ($defaultQuery !== '') {
            $session['default_query'] = mb_substr($defaultQuery, 0, 120);
        }
        $session['checklist']['min_sentences'] = max(0, min(50, (int) ($input['min_sentences'] ?? 8)));
        $session['checklist']['min_links'] = max(0, min(20, (int) ($input['min_links'] ?? 3)));
    }

    if ($tab === 'rules') {
        foreach (getDefaultScoringRules() as $key => $default) {
            $rule = $session['scoring_rules'][$key];
            $rule['enabled'] = !empty($input['rules'][$key]['enabled']);
            if (isset($input['rules'][$key]['points'])) {
                $rule['points'] = max(0, min(1000, (float) str_replace(',', '.', $input['rules'][$key]['points'])));
            }
            foreach (['max_count', 'target', 'threshold'] as $extra) {
                if (array_key_exists($extra, $default) && isset($input['rules'][$key][$extra])) {
                    $rule[$extra] = max(0, min(5000, (float) str_replace(',', '.', $input['rules'][$key][$extra])));
                }
            }
            $session['scoring_rules'][$key] = $rule;
        }
    }

    // The AI is switched on only after the teacher has confirmed the privacy notice.
    if ($tab === 'overview') {
        $session['ai']['enabled'] = aiConfigured() && !empty($input['ai_enabled']) && !empty($input['privacy_confirmed']);
    }

    if ($tab === 'ads') {
        $session['ads']['enabled'] = !empty($input['ads_enabled']);
        $budget = parseEuroToCents($input['budget'] ?? '');
        if ($budget !== null) {
            $session['ads']['budget'] = max(0, min(100000, $budget));
        }
        if (array_key_exists($input['price_preset'] ?? '', AD_PRICE_PRESETS)) {
            $session['ads']['price_preset'] = $input['price_preset'];
        }
    }

    saveSession($sessionId, $session);
}
