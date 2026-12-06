<?php
/**
 * Start page of a class: big search box with the class's default search.
 */
$title = 'Suchly – ' . $session['topic'];
require VIEWS . '/partials/head.php';
?>
<div class="page">
<div class="class-home">
    <header><?php require VIEWS . '/partials/toplinks.php'; ?></header>
    <main class="center">
        <div style="width:100%;max-width:584px"><?php require VIEWS . '/partials/alerts.php'; ?></div>
        <h1 style="margin:0"><?= wordmark('wordmark-big') ?></h1>
        <p class="topic-line">Thema eurer Klasse: <b><?= e($session['topic']) ?></b> · <?= count($articles) ?> <?= count($articles) === 1 ? 'Artikel' : 'Artikel' ?></p>
        <form action="<?= e(url($sessionId, 'search')) ?>" method="get" role="search">
            <div class="searchbar searchbar-big">
                <label class="visually-hidden" for="q">Suchbegriff</label>
                <input id="q" type="search" name="q" value="<?= e($session['default_query']) ?>" autocomplete="off" autofocus>
                <button class="search-button" type="submit" aria-label="Suchen"><?= searchIcon(18) ?></button>
            </div>
            <div class="buttons">
                <button class="btn" type="submit">Suchly-Suche</button>
                <button class="btn" type="submit" formaction="<?= e(url($sessionId, 'lucky')) ?>">Auf gut Glück!</button>
            </div>
        </form>
    </main>
</div>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
