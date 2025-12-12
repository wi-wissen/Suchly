<?php
$rankedArticles = rankArticles($sessionId);
$isDemo = isReadOnlySession($sessionId);
$userArticle = getUserArticle($sessionId); // Artikel des Users laden
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suche: <?= e($session['search_term']) ?> - Suchly</title>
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

<div class="container" x-data="{ showAdminLogin: false, showBreakdown: {} }">
    
    <div class="search-box" style="margin-bottom: 1rem;">
        <span class="search-icon">🔍</span>
        <input type="text" value="<?= e($session['search_term']) ?>" readonly>
    </div>

    <?php if (!$isDemo): ?>
    <div class="header-actions" style="display: flex; gap: 0.5rem; margin-bottom: 2rem; flex-wrap: wrap;">
        <?php if ($userArticle === null): ?>
            <a href="<?= url($sessionId, 'new') ?>" class="btn btn-primary">Neuen Artikel schreiben</a>
        <?php else: ?>
            <a href="<?= articleUrl($sessionId, $userArticle, 'edit') ?>" class="btn btn-primary">Meinen Artikel bearbeiten</a>
        <?php endif; ?>
        
        <?php if (isAdmin($sessionId)): ?>
            <a href="<?= url($sessionId, 'admin') ?>" class="btn btn-secondary">Einstellungen</a>
            <form method="POST" action="<?= url($sessionId, 'admin/logout') ?>" style="display: inline;">
                <button type="submit" class="btn btn-secondary">Abmelden</button>
            </form>
        <?php else: ?>
            <button @click="showAdminLogin = true" class="btn btn-secondary">Admin-Login</button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?= e($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= e($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if ($isDemo): ?>
    <div class="alert alert-info">
        Dies ist eine Demo-Session. <a href="/" style="text-decoration: underline; font-weight: 500;">Erstelle deine eigene Session</a>, um Artikel zu schreiben.
    </div>
    <?php endif; ?>

    <?php if (empty($rankedArticles)): ?>
        <div class="empty-state">
            <h2>Noch keine Artikel vorhanden</h2>
            <p>Sei der/die Erste und schreibe einen Artikel zum Thema "<?= e($session['search_term']) ?>"!</p>
        </div>
    <?php else: ?>
        <div class="results-list">
            <?php foreach ($rankedArticles as $index => $result): ?>
                <?php 
                $article = $result['article']; 
                $position = $index + 1;
                // Admin darf alles bearbeiten, normale User nur eigene Artikel
                $canEdit = (isAdmin($sessionId) || isset($_SESSION['article_secrets'][$article['id']])) && !$isDemo;
                ?>
                <div class="result-card">
                    <div class="result-header">
                        <span class="position"><?= $position ?>.</span>
                        <h3>
                            <a href="<?= articleUrl($sessionId, $article) ?>">
                                <?= e($article['title']) ?>
                            </a>
                        </h3>
                        <span class="score <?= $result['score'] < 0 ? 'negative' : '' ?>">
                            <?= $result['score'] ?> Pkt.
                        </span>
                    </div>
                    
                    <div class="result-meta">
                        von <?= e($article['author']) ?>
                    </div>
                    
                    <p class="result-description">
                        <?= e($article['description'] ?? substr($article['body'], 0, 150) . '...') ?>
                    </p>
                    
                    <div class="result-actions">
                        <a href="<?= articleUrl($sessionId, $article) ?>" class="btn btn-sm btn-primary">Artikel lesen</a>
                        
                        <?php if ($canEdit): ?>
                            <a href="<?= articleUrl($sessionId, $article, 'edit') ?>" class="btn btn-sm btn-secondary">Bearbeiten</a>
                        <?php endif; ?>
                        
                        <button @click="showBreakdown['<?= $article['id'] ?>'] = !showBreakdown['<?= $article['id'] ?>']" 
                                class="btn btn-sm btn-secondary">
                            <span x-show="!showBreakdown['<?= $article['id'] ?>']">Punkte anzeigen</span>
                            <span x-show="showBreakdown['<?= $article['id'] ?>']">Punkte ausblenden</span>
                        </button>
                        
                        <?php if (isAdmin($sessionId)): ?>
                            <form method="POST" action="<?= url($sessionId, 'delete/' . $article['id']) ?>" 
                                  onsubmit="return confirm('Artikel wirklich löschen?')" style="display: inline;">
                                <button type="submit" class="btn btn-sm btn-danger">Löschen</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    
                    <div x-show="showBreakdown['<?= $article['id'] ?>']" class="breakdown-panel" style="display: none;">
                        <h4>Punkteverteilung:</h4>
                        <?php foreach ($result['breakdown'] as $key => $data): ?>
                            <div class="breakdown-item">
                                <span class="breakdown-check"><?= isset($data['active']) ? ($data['active'] ? '✓' : '✗') : '•' ?></span>
                                <span class="breakdown-label"><?= e($data['label']) ?>:</span>
                                <span class="breakdown-points <?= $data['points'] < 0 ? 'negative' : '' ?>">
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
                            Gesamt: <strong><?= $result['score'] ?> Pkt.</strong>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Admin-Login Modal -->
    <div x-show="showAdminLogin" 
         @click.away="showAdminLogin = false"
         class="modal" 
         style="display: none;">
        <div class="modal-content" @click.stop>
            <h3>Admin-Login</h3>
            <form method="POST" action="<?= url($sessionId, 'admin/login') ?>">
                <div class="form-group">
                    <label for="admin_token">Admin-Token:</label>
                    <input type="text" name="admin_token" id="admin_token" required autofocus>
                </div>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-primary">Anmelden</button>
                    <button type="button" @click="showAdminLogin = false" class="btn btn-secondary">Abbrechen</button>
                </div>
            </form>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>
