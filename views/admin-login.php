<?php
/**
 * Login to the teacher area with the teacher code.
 */
$title = 'Lehrer:in-Bereich – Suchly';
require VIEWS . '/partials/head.php';
?>
<div class="page">
<main class="simple">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <h1>Lehrer:in-Bereich</h1>
    <p class="muted">Klasse <b style="color:#222"><?= e($sessionId) ?></b> · <?= e($session['topic']) ?></p>
    <?php require VIEWS . '/partials/alerts.php'; ?>
    <form method="post" action="<?= e(url($sessionId, 'admin/login')) ?>">
        <?= csrfField() ?>
        <label class="field">
            <span>Lehrer:in-Code</span>
            <input type="text" name="token" autocomplete="off" autocapitalize="none" required autofocus>
        </label>
        <button class="btn btn-primary" type="submit">Anmelden</button>
        <a class="btn" href="<?= e(url($sessionId)) ?>">Zurück zur Suche</a>
    </form>
    <?php if ($isDemo): ?>
        <p class="alert alert-info" style="margin-top:24px">Demo: Der Lehrer:in-Code ist <b><?= e($session['admin_token']) ?></b>. Du kannst dir alles ansehen, aber nichts speichern.</p>
    <?php else: ?>
        <p class="muted small" style="margin-top:24px">Den Code hast du beim Anlegen der Klasse bekommen. Schüler:innen brauchen ihn nicht.</p>
    <?php endif; ?>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
