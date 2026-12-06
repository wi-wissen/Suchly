<?php
/**
 * Shown once after a teacher created a class: class code for the students, teacher code for the teacher.
 */
$title = 'Klasse angelegt – Suchly';
$alpine = true;
$classLink = siteHost() . baseUrl() . '/' . $sessionId;
require VIEWS . '/partials/head.php';
?>
<div class="page" x-data="{ beamer: false, copied: '' }">
<main class="created">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <h1>Deine Klasse ist bereit</h1>
    <p class="muted">Thema: <b style="color:#222"><?= e($session['topic']) ?></b></p>

    <div class="code-card">
        <div class="label">Klassen-Code – für die Tafel</div>
        <div class="code"><?= e($sessionId) ?></div>
        <div class="link"><?= e($classLink) ?></div>
        <div class="code-row">
            <button class="btn" type="button" @click="navigator.clipboard.writeText('<?= e($classLink) ?>'); copied = 'link'">
                <span x-text="copied === 'link' ? 'Kopiert ✓' : 'Link kopieren'">Link kopieren</span>
            </button>
            <button class="btn btn-primary" type="button" @click="beamer = true">Groß auf dem Beamer zeigen</button>
        </div>
    </div>

    <div class="code-card secret-box">
        <div class="label">Nur für dich: Lehrer:in-Code</div>
        <div class="code-small" style="margin:8px 0 12px"><?= e($session['admin_token']) ?></div>
        <button class="btn" type="button" @click="navigator.clipboard.writeText('<?= e($session['admin_token']) ?>'); copied = 'token'">
            <span x-text="copied === 'token' ? 'Kopiert ✓' : 'Code kopieren'">Code kopieren</span>
        </button>
        <p class="small" style="margin:14px 0 0;color:#555;line-height:1.5">
            Damit kommst du von jedem Gerät in den Lehrer:in-Bereich: Punkte-Regeln, Werbung, Übersicht, Artikel löschen.
            Nicht an die Klasse weitergeben. <b>Die Klasse wird heute Nacht automatisch gelöscht.</b>
        </p>
    </div>

    <p style="text-align:center"><a class="btn btn-primary" href="<?= e(url($sessionId, 'admin')) ?>">Weiter zu den Einstellungen</a></p>

    <div class="beamer" x-show="beamer" x-cloak @click="beamer = false" @keydown.escape.window="beamer = false">
        <?= wordmark('wordmark-big') ?>
        <div class="code"><?= e($sessionId) ?></div>
        <div class="link"><?= e($classLink) ?></div>
        <span class="muted">Zum Schließen klicken</span>
    </div>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
