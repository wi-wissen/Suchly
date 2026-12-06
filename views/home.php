<?php
/**
 * Public landing page: what Suchly is, the demo, joining a class, creating a class.
 * Variables: $error
 */
$title = 'Suchly – die Übungs-Suchmaschine für den Unterricht';
require VIEWS . '/partials/head.php';
?>
<div class="page">
<main class="landing">
    <h1 style="margin:0"><?= wordmark('wordmark-big') ?></h1>
    <p class="tagline">Die Übungs-Suchmaschine für den Unterricht</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form action="<?= e(url(DEMO_SESSION_ID, 'search')) ?>" method="get" role="search">
        <div class="searchbar searchbar-big">
            <label class="visually-hidden" for="demo-q">Suchbegriff</label>
            <input id="demo-q" type="text" name="q" value="drache" readonly>
            <span class="demo-tag">Demo</span>
            <button class="search-button" type="submit" aria-label="Demo ausprobieren"><?= searchIcon(18) ?></button>
        </div>
        <p style="margin:18px 0 0"><button class="btn" type="submit">Demo ausprobieren</button></p>
        <p class="demo-hint">Die Demo zeigt Beispielartikel über Drachen. Der Suchbegriff ist fest vorgegeben.</p>
    </form>

    <section class="steps" aria-label="So funktioniert’s">
        <div class="step">
            <span class="num">Schritt 1</span>
            <b>Lehrer:in legt eine Suchmaschine für die Klasse an</b>
            <p>mit einem Thema und einem Klassen-Code</p>
        </div>
        <div class="step">
            <span class="num">Schritt 2</span>
            <b>Die Klasse schreibt Artikel</b>
            <p>und verweist dabei aufeinander</p>
        </div>
        <div class="step">
            <span class="num">Schritt 3</span>
            <b>Alle suchen und vergleichen</b>
            <p>Wer steht oben – und warum?</p>
        </div>
    </section>

    <section class="landing-forms">
        <form class="box" action="<?= baseUrl() ?>/join" method="get">
            <h2>Mit deiner Klasse mitmachen</h2>
            <p>Gib den Klassen-Code ein, den deine Lehrer:in an die Tafel schreibt.</p>
            <div class="inline-form">
                <label class="visually-hidden" for="code">Klassen-Code</label>
                <input id="code" type="text" name="code" placeholder="z. B. k7b2x" maxlength="5" autocomplete="off" autocapitalize="none" required>
                <button class="btn btn-primary" type="submit">Beitreten</button>
            </div>
        </form>

        <form class="box" action="<?= baseUrl() ?>/create" method="post">
            <?= csrfField() ?>
            <h2>Für Lehrer:innen: Klasse anlegen</h2>
            <p>Zu welchem Thema schreibt deine Klasse?</p>
            <div class="inline-form">
                <label class="visually-hidden" for="topic">Thema</label>
                <input id="topic" type="text" name="topic" placeholder="z. B. Schule 2050" maxlength="60" required>
                <button class="btn btn-primary" type="submit">Anlegen</button>
            </div>
        </form>
    </section>

    <p class="fineprint">Ohne Anmeldung. Alles wird in der Nacht automatisch gelöscht.</p>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
