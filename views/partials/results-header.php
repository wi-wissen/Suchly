<?php
/**
 * Header of the result pages: wordmark, search box, links to the own website and the teacher area.
 * Variables: $sessionId, $session, $query, $userArticle, $isDemo, $isAdmin, $activeTab (search|images|ranking)
 */
$activeTab = $activeTab ?? 'search';
?>
<header class="results-header">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <form action="<?= e(url($sessionId, $activeTab === 'ranking' || $activeTab === 'images' ? $activeTab : 'search')) ?>" method="get" role="search">
        <div class="searchbar">
            <label class="visually-hidden" for="q">Suchbegriff</label>
            <input id="q" type="search" name="q" value="<?= e($query) ?>" autocomplete="off">
            <button class="search-button" type="submit" aria-label="Suchen"><?= searchIcon() ?></button>
        </div>
    </form>
    <?php require VIEWS . '/partials/toplinks.php'; ?>
</header>
