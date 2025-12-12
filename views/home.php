<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Suchly - Suchmaschinen verstehen lernen</title>
    <link rel="stylesheet" href="style.css">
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

<div class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?= e($_SESSION['error']) ?>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['new_session'])): ?>
        <div class="card success-card">
            <h2>✅ Session erstellt!</h2>
            
            <div class="info-box">
                <label>Session-Link:</label>
                <div class="copy-box">
                    <input type="text" readonly value="<?= (defined('BASE_URL') && !empty(BASE_URL) ? BASE_URL : 'http://' . $_SERVER['HTTP_HOST']) . url($_SESSION['new_session']['session_id']) ?>" id="sessionLink">
                    <button onclick="copyToClipboard('sessionLink')" class="btn btn-sm btn-secondary">Kopieren</button>
                </div>
            </div>
            
            <div class="info-box">
                <label>Admin-Token:</label>
                <div class="copy-box">
                    <input type="text" readonly value="<?= $_SESSION['new_session']['admin_token'] ?>" id="adminToken">
                    <button onclick="copyToClipboard('adminToken')" class="btn btn-sm btn-secondary">Kopieren</button>
                </div>
            </div>
            
            <div class="warning-box">
                <strong>⚠️ Wichtig:</strong> Speichere diese Daten! Die Session wird nachts automatisch gelöscht.
            </div>
            
            <a href="<?= url($_SESSION['new_session']['session_id']) ?>" class="btn btn-primary btn-large btn-full">Zur Session</a>
        </div>
        <?php unset($_SESSION['new_session']); ?>
    <?php else: ?>
        
        <div class="hero">
            <h1>🔍 Suchly</h1>
        </div>

        <div class="description-section" x-data="{ expanded: false }">
            <p class="subtitle">
                Lerne, wie Suchmaschinen-Rankings funktionieren. 
                <button @click="expanded = !expanded" class="expand-link" type="button">
                    <span x-show="!expanded">Mehr erfahren ↓</span>
                    <span x-show="expanded">Weniger ↑</span>
                </button>
            </p>
            
            <div x-show="expanded" 
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 transform scale-95"
                 x-transition:enter-end="opacity-100 transform scale-100"
                 class="description-expanded"
                 style="display: none;">
                <p>
                    Hier kannst du am Beispiel von Drachen sehen, wie eine Suchmaschine das Ranking von Suchergebnissen ausrechnet. 
                    In einer eigenen Session kannst du eigene Artikel zu einem Thema deiner Wahl schreiben und verschiedene Ranking-Algorithmen ausprobieren.
                </p>
            </div>
        </div>

        <?php if (loadSession('suche')): ?>
        <div class="landing-search">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" value="Drache" readonly>
            </div>
            <a href="<?= url('suche') ?>" class="btn btn-primary btn-large btn-full">Suche</a>
        </div>

        <div class="divider">oder</div>
        <?php endif; ?>

        <div class="cards-grid">
            <div class="card">
                <h2>Neue Session erstellen</h2>
                <form method="POST" action="?action=create_session">
                    <div class="form-group">
                        <label for="search_term">Suchbegriff:</label>
                        <input type="text" name="search_term" id="search_term" required placeholder="z.B. Drachen, Vulkane, ...">
                        <small>Zu diesem Begriff werden Schüler:innen Artikel schreiben.</small>
                    </div>
                    
                    <!-- FriendlyCaptcha Widget -->
                    <?php if (defined('FRIENDLYCAPTCHA_SITEKEY')): ?>
                    <div class="form-group">
                        <div class="frc-captcha" data-sitekey="<?= FRIENDLYCAPTCHA_SITEKEY ?>"></div>
                    </div>
                    <script type="module" src="https://cdn.friendlycaptcha.com/widget.module.min.js" async defer></script>
                    <script nomodule src="https://cdn.friendlycaptcha.com/widget.min.js" async defer></script>
                    <?php endif; ?>
                    
                    <button type="submit" class="btn btn-primary btn-large btn-full">Session erstellen</button>
                </form>
            </div>

            <div class="card">
                <h2>Bestehender Session beitreten</h2>
                <form method="GET">
                    <div class="form-group">
                        <label for="session_id">Session-Code:</label>
                        <input type="text" name="session" id="session_id" required placeholder="z.B. a8f3k" pattern="[a-z0-9]{5}" maxlength="5">
                        <small>5 Zeichen (Kleinbuchstaben und Zahlen)</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-large btn-full">Beitreten</button>
                </form>
            </div>
        </div>

    <?php endif; ?>
</div>

<script>
function copyToClipboard(elementId) {
    const input = document.getElementById(elementId);
    input.select();
    document.execCommand('copy');
    
    // Visual Feedback
    const btn = event.target;
    const originalText = btn.textContent;
    btn.textContent = '✓ Kopiert';
    setTimeout(() => {
        btn.textContent = originalText;
    }, 2000);
}
</script>

<?php include 'footer.php'; ?>
