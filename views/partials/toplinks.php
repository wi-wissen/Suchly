<?php
/**
 * Links top right: ad page, own website, teacher area.
 */
?>
<nav class="toplinks" aria-label="Klasse">
    <?php if ($isDemo): ?>
        <span class="muted">Demo – nur ansehen</span>
        <a class="plain" href="<?= e(url($sessionId, 'admin')) ?>">Lehrer:in-Bereich</a>
        <a class="btn btn-primary btn-small" href="<?= baseUrl() ?>/">Eigene Klasse anlegen</a>
    <?php else: ?>
        <?php if ($session['ads']['enabled'] && $userArticle): ?>
            <a class="plain" href="<?= e(url($sessionId, 'ads')) ?>">Werben</a>
        <?php endif; ?>
        <a class="plain" href="<?= e(url($sessionId, 'admin')) ?>">Lehrer:in-Bereich</a>
        <?php if ($userArticle): ?>
            <a class="btn btn-primary btn-small" href="<?= e(articleUrl($sessionId, $userArticle)) ?>">Meine Website</a>
        <?php else: ?>
            <a class="btn btn-primary btn-small" href="<?= e(url($sessionId, 'new')) ?>">Artikel schreiben</a>
        <?php endif; ?>
    <?php endif; ?>
</nav>
