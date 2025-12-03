<?php
if (!$articleId) {
    header("Location: ?session=$sessionId");
    exit;
}

$article = loadArticle($sessionId, $articleId);
if (!$article) {
    $_SESSION['error'] = 'Artikel nicht gefunden';
    header("Location: ?session=$sessionId");
    exit;
}

// Score berechnen für Breakdown
$allArticles = loadArticles($sessionId);
$scoring = calculateScore($article, $session['search_term'], $session['scoring_rules'], $allArticles);

// Highlight-Modus?
$highlight = isset($_GET['highlight']) && $_GET['highlight'] == '1';
$bodyText = $highlight ? highlightKeyword($article['body'], $session['search_term']) : $article['body'];

// Verlinkte Artikel laden
$linkedArticles = [];
foreach ($article['outgoing_links'] as $linkId) {
    $linked = loadArticle($sessionId, $linkId);
    if ($linked) {
        $linkedArticles[] = $linked;
    }
}

// Kann User bearbeiten?
$canEdit = isset($_SESSION['article_secrets'][$article['id']]) && !isReadOnlySession($sessionId);

// Titel auf 100 Zeichen kürzen für Anzeige
$displayTitle = mb_strlen($article['title']) > 100 
    ? mb_substr($article['title'], 0, 100) . '...' 
    : $article['title'];

// Description auf 200 Zeichen kürzen
$displayDescription = '';
if (!empty($article['description'])) {
    $displayDescription = mb_strlen($article['description']) > 200 
        ? mb_substr($article['description'], 0, 200) . '...' 
        : $article['description'];
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($displayTitle) ?> - Suchly</title>
    <link rel="stylesheet" href="/style.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Favicon from https://favicon.io/emoji-favicons/magnifying-glass-tilted-left -->
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>

<div class="container" x-data="{ showBreakdown: false }">
    
    <div class="article-header">
        <a href="<?= url($sessionId) ?>" class="back-link">← Zurück zur Suche</a>
        
        <?php if ($canEdit): ?>
            <div class="article-actions">
                <a href="<?= articleUrl($sessionId, $article, 'edit') ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                <a href="<?= articleUrl($sessionId, $article, 'links') ?>" class="btn btn-sm btn-secondary">Links ändern</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= e($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <article class="article-view">
        <h1><?= e($displayTitle) ?></h1>
        <div class="article-meta">von <?= e($article['author']) ?></div>

        <?php if (!empty($displayDescription)): ?>
            <p class="article-description" style="font-style: italic; color: #666; margin: 1rem 0;">
                <?= e($displayDescription) ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($article['image_url'])): ?>
            <div class="article-image">
                <img src="<?= e($article['image_url']) ?>" alt="<?= e($article['title']) ?>">
                <?php if (!empty($article['image_author'])): ?>
                    <div class="image-credit">
                        Foto von 
                        <?php if (!empty($article['image_author_url'])): ?>
                            <a href="<?= e($article['image_author_url']) ?>?utm_source=suchly.wi7.net&utm_medium=referral" target="_blank" rel="noopener"><?= e($article['image_author']) ?></a>
                        <?php else: ?>
                            <?= e($article['image_author']) ?>
                        <?php endif; ?>
                        auf <a href="https://unsplash.com?utm_source=suchly.wi7.net&utm_medium=referral" target="_blank" rel="noopener">Unsplash</a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="article-body">
            <?= nl2br(simpleMarkdown($bodyText)) ?>
        </div>

        <?php if (!empty($linkedArticles)): ?>
            <div class="article-links">
                <h3>Weiterführende Artikel:</h3>
                <ul>
                    <?php foreach ($linkedArticles as $linked): ?>
                        <li>
                            <a href="<?= articleUrl($sessionId, $linked) ?>">
                                → <?= e($linked['title']) ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="article-footer">
            <button @click="showBreakdown = !showBreakdown" class="btn btn-secondary">
                <span x-show="!showBreakdown">Punkte anzeigen</span>
                <span x-show="showBreakdown">Punkte ausblenden</span>
            </button>
        </div>

        <div x-show="showBreakdown" class="breakdown-panel" style="display: none;">
            <h4>Punkteverteilung:</h4>
            <?php foreach ($scoring['breakdown'] as $key => $data): ?>
                <div class="breakdown-item">
                    <span class="breakdown-check"><?= isset($data['active']) ? ($data['active'] ? '✓' : '✗') : '•' ?></span>
                    <span class="breakdown-label"><?= e($data['label']) ?>:</span>
                    <span class="breakdown-points">
                        <?php if (isset($data['count'])): ?>
                            <?= $data['count'] ?> × <?= $data['points_per'] ?> = <?= $data['points'] ?> Pkt.
                        <?php elseif (isset($data['density'])): ?>
                            <?= $data['density'] ?>% Dichte = <?= $data['points'] ?> Pkt.
                        <?php elseif (isset($data['current']) && isset($data['target'])): ?>
                            <?= $data['current'] ?> / <?= $data['target'] ?> Wörter (Δ <?= $data['deviation'] ?>) = <?= $data['points'] ?> Pkt.
                        <?php else: ?>
                            <?= $data['points'] ?> Pkt.
                        <?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
            <div class="breakdown-total">
                Gesamt: <strong><?= $scoring['score'] ?> Pkt.</strong>
            </div>
        </div>
    </article>

</div>

<?php include 'footer.php'; ?>
