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

// Alle Artikel außer dem aktuellen laden
$allArticles = loadArticles($sessionId);
$otherArticles = array_filter($allArticles, fn($a) => $a['id'] !== $article['id']);

// Bereits verlinkte Artikel
$currentLinks = $article['outgoing_links'] ?? [];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verweise hinzufügen - Suchly</title>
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

<div class="container" x-data="{ searchQuery: '' }">
    
    <div class="article-header">
        <a href="<?= articleUrl($sessionId, $article) ?>" class="back-link">← Zurück zum Artikel</a>
    </div>

    <div class="card">
        <h1>Verweise auf andere Artikel hinzufügen</h1>
        <p class="subtitle">Wähle Artikel aus, auf die du in deinem Text verweisen möchtest.</p>

        <?php if (empty($otherArticles)): ?>
            <div class="empty-state">
                <p>Es gibt noch keine anderen Artikel in dieser Session.</p>
                <p>Sobald andere Schüler:innen Artikel schreiben, kannst du hier Verweise hinzufügen.</p>
            </div>
            
            <div class="form-actions">
                <a href="<?= articleUrl($sessionId, $article) ?>" class="btn btn-primary">Weiter zum Artikel</a>
            </div>
        <?php else: ?>
            
            <div class="form-group">
                <label for="search">Suche:</label>
                <input type="text" id="search" x-model="searchQuery" 
                       placeholder="Artikel durchsuchen...">
            </div>

            <form method="POST" action="<?= url($sessionId, 'links/' . $articleId . '/update') ?>">
                <div class="articles-list">
                    <?php foreach ($otherArticles as $other): ?>
                        <div class="article-checkbox-item"
                             x-show="searchQuery === '' || 
                                     '<?= strtolower(e($other['title'])) ?>'.includes(searchQuery.toLowerCase()) ||
                                     '<?= strtolower(e($other['author'])) ?>'.includes(searchQuery.toLowerCase())">
                            <label>
                                <input type="checkbox" 
                                       name="links[]" 
                                       value="<?= e($other['id']) ?>"
                                       <?= in_array($other['id'], $currentLinks) ? 'checked' : '' ?>>
                                <div class="checkbox-content">
                                    <strong><?= e($other['title']) ?></strong>
                                    <small>von <?= e($other['author']) ?></small>
                                </div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Speichern</button>
                    <a href="<?= articleUrl($sessionId, $article) ?>" class="btn btn-secondary">Überspringen</a>
                </div>
            </form>
        <?php endif; ?>
    </div>

</div>

<?php include 'footer.php'; ?>
