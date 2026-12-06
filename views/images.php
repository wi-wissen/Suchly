<?php
/**
 * Images tab: title images of the results, in the order of the ranking.
 */
$title = $query . ' – Bilder – Suchly';
$activeTab = 'images';
$withImage = array_filter($ranked, fn($entry) => !empty($entry['article']['image_url']));
$withoutImage = array_filter($ranked, fn($entry) => empty($entry['article']['image_url']));
require VIEWS . '/partials/head.php';
?>
<div class="page">
<?php require VIEWS . '/partials/results-header.php'; ?>
<?= resultTabs($sessionId, $query, 'images', $canSeeScores) ?>
<main>
    <div class="images-grid">
        <?php foreach ($withImage as $entry): $article = $entry['article']; ?>
        <a class="image-card" href="<?= e(resultUrl($sessionId, $article, $query)) ?>">
            <img src="<?= e(decodeStored($article['image_url'])) ?>" alt="" loading="lazy">
            <span class="site-name" style="color:#545454"><small><?= e(decodeStored($article['site_name'])) ?></small></span>
            <span class="title"><?= e(decodeStored($article['title'])) ?></span>
        </a>
        <?php endforeach; ?>
        <?php if (empty($ranked)): ?>
            <p class="empty">Zu <b><?= e($query) ?></b> wurde kein Artikel gefunden.</p>
        <?php endif; ?>
    </div>
    <?php if (!empty($withoutImage)): ?>
    <p class="images-note">
        Ohne Titelbild und deshalb hier nicht zu sehen:
        <?php $i = 0; foreach ($withoutImage as $entry): ?><?= $i++ ? ', ' : '' ?><a href="<?= e(resultUrl($sessionId, $entry['article'], $query)) ?>"><?= e(decodeStored($entry['article']['title'])) ?></a><?php endforeach; ?>
    </p>
    <?php endif; ?>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
