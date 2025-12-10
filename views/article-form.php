<?php
$isEdit = $action === 'edit';
$article = null;
$secret = null;

if ($isEdit) {
    if (!$articleId) {
        header("Location: " . url($sessionId));
        exit;
    }
    
    $article = loadArticle($sessionId, $articleId);
    if (!$article) {
        $_SESSION['error'] = 'Artikel nicht gefunden';
        header("Location: " . url($sessionId));
        exit;
    }
    
    // Admin darf alles bearbeiten, normale User brauchen Secret
    if (isAdmin($sessionId)) {
        $secret = $article['secret']; // Admin verwendet Original-Secret
    } else {
        $secret = $_SESSION['article_secrets'][$article['id']] ?? null;
        if (!$secret || !canEditArticle($article['id'], $secret)) {
            $_SESSION['error'] = 'Sie haben keine Berechtigung, diesen Artikel zu bearbeiten.';
            header("Location: " . url($sessionId));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Artikel bearbeiten' : 'Neuen Artikel schreiben' ?> - Suchly</title>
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

<div class="container" x-data="{
    showUnsplash: false,
    unsplashQuery: '',
    unsplashResults: [],
    imageUrl: '<?= $article ? e($article['image_url']) : '' ?>',
    imageAuthor: '<?= $article ? e($article['image_author'] ?? '') : '' ?>',
    imageAuthorUrl: '<?= $article ? e($article['image_author_url'] ?? '') : '' ?>',
    searchUnsplash() {
        if (!this.unsplashQuery) return;
        
        fetch(`/api/unsplash?q=${encodeURIComponent(this.unsplashQuery)}`)
            .then(res => res.json())
            .then(data => {
                this.unsplashResults = data.results || [];
            });
    },
    selectUnsplashImage(photo) {
        this.imageUrl = photo.urls.regular;
        this.imageAuthor = photo.user.name;
        this.imageAuthorUrl = photo.user.links.html;
        
        document.getElementById('image_url').value = photo.urls.regular;
        document.getElementById('image_author').value = photo.user.name;
        document.getElementById('image_author_url').value = this.imageAuthorUrl;
        
        // Trigger Download-Tracking (Unsplash Anforderung)
        fetch(photo.links.download_location + '?client_id=<?= UNSPLASH_ACCESS_KEY ?>');
        
        this.showUnsplash = false;
    }
}">
    
    <div class="article-header">
        <a href="<?= url($sessionId) ?>" class="back-link">← Zurück zur Suche</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= e($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <h1><?= $isEdit ? 'Artikel bearbeiten' : 'Neuen Artikel schreiben' ?></h1>
        
        <form method="POST" action="<?= $isEdit ? articleUrl($sessionId, $article, 'edit') : url($sessionId, 'new') ?>">
            <?php if ($isEdit): ?>
                <input type="hidden" name="secret" value="<?= e($secret) ?>">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="title">Titel: * (max. 100 Zeichen)</label>
                <input type="text" name="title" id="title" required 
                       maxlength="100"
                       value="<?= $article ? e($article['title']) : '' ?>"
                       placeholder="z.B. Der feuerspuckende Drache">
            </div>
            
            <div class="form-group">
                <label for="author">Dein Name: *</label>
                <input type="text" name="author" id="author" required 
                       value="<?= $article ? e($article['author']) : '' ?>"
                       placeholder="Max Mustermann">
            </div>
            
            <div class="form-group">
                <label for="description">Kurzbeschreibung: (max. 200 Zeichen)</label>
                <textarea name="description" id="description" rows="2"
                          maxlength="200"
                          placeholder="Eine kurze Zusammenfassung für die Suchergebnisse..."><?= $article ? e($article['description']) : '' ?></textarea>
                <small>Erscheint in den Suchergebnissen</small>
            </div>
            
            <div class="form-group">
                <label>Bild:</label>
                <?php if (defined('UNSPLASH_ACCESS_KEY')): ?>
                    <input type="hidden" name="image_url" id="image_url" x-model="imageUrl">
                    <input type="hidden" name="image_author" id="image_author" x-model="imageAuthor">
                    <input type="hidden" name="image_author_url" id="image_author_url" x-model="imageAuthorUrl">
                    
                    <div x-show="imageUrl" class="mb-2">
                        <img :src="imageUrl" alt="Gewähltes Bild" style="max-width: 100%; max-height: 200px; border-radius: 4px;">
                        <p x-show="imageAuthor" class="text-muted" style="font-size: 12px; margin-top: 8px;">
                            Foto von <span x-text="imageAuthor"></span> auf Unsplash
                        </p>
                    </div>
                    
                    <button type="button" @click="showUnsplash = true" class="btn btn-sm btn-secondary">
                        <span x-text="imageUrl ? 'Anderes Bild wählen' : 'Bild von Unsplash wählen'"></span>
                    </button>
                    
                    <button type="button" @click="imageUrl = ''; imageAuthor = ''; imageAuthorUrl = ''; document.getElementById('image_url').value = ''; document.getElementById('image_author').value = ''; document.getElementById('image_author_url').value = ''" 
                            x-show="imageUrl" class="btn btn-sm btn-secondary ml-2">
                        Bild entfernen
                    </button>
                <?php else: ?>
                    <input type="url" name="image_url" id="image_url" 
                           value="<?= $article ? e($article['image_url']) : '' ?>"
                           placeholder="https://images.unsplash.com/...">
                <?php endif; ?>
            </div>
            
            <div class="form-group">
                <label for="body">Artikel-Text: *</label>
                <textarea name="body" id="body" rows="12" required
                          maxlength="5000"
                          placeholder="Schreibe hier deinen Artikel..."><?= $article ? e($article['body']) : '' ?></textarea>
                <small>Tipp: Je öfter du das Suchwort "<?= e($session['search_term']) ?>" verwendest, desto höher wird dein Ranking.</small>
            </div>

            <?php 
            // Andere Artikel laden für Links
            $allArticles = loadArticles($sessionId);
            $otherArticles = array_filter($allArticles, fn($a) => !$article || $a['id'] !== $article['id']);
            $currentLinks = $article['outgoing_links'] ?? [];
            ?>

            <?php if (!empty($otherArticles)): ?>
            <div class="form-group" x-data="{ searchQuery: '' }">
                <label>Verweise auf andere Artikel:</label>
                
                <div class="form-group mt-2">
                    <input type="text" x-model="searchQuery" 
                           placeholder="Artikel durchsuchen...">
                </div>

                <div class="articles-list" style="max-height: 300px; overflow-y: auto;">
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
            </div>
            <?php endif; ?>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?= $isEdit ? 'Änderungen speichern' : 'Artikel erstellen' ?>
                </button>
                <a href="<?= url($sessionId) ?>" class="btn btn-secondary">Abbrechen</a>
            </div>
        </form>
    </div>

    <!-- Unsplash Modal -->
    <?php if (defined('UNSPLASH_ACCESS_KEY')): ?>
    <div x-show="showUnsplash" 
         @click.away="showUnsplash = false"
         class="modal" 
         style="display: none;"
         x-cloak>
        <div class="modal-content modal-large" @click.stop>
            <h3>Bild von Unsplash auswählen</h3>
            
            <div class="form-group">
                <input type="text" x-model="unsplashQuery" placeholder="Suchbegriff eingeben..." 
                       @keyup.enter="searchUnsplash()">
                <button @click="searchUnsplash()" class="btn btn-primary mt-2">Suchen</button>
            </div>
            
            <div class="unsplash-grid" x-show="unsplashResults.length > 0">
                <template x-for="photo in unsplashResults" :key="photo.id">
                    <div class="unsplash-item" @click="selectUnsplashImage(photo)">
                        <img :src="photo.urls.small" :alt="photo.alt_description">
                        <div class="unsplash-overlay">Auswählen</div>
                    </div>
                </template>
            </div>
            
            <div class="modal-actions">
                <button type="button" @click="showUnsplash = false" class="btn btn-secondary">Schließen</button>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include 'footer.php'; ?>
