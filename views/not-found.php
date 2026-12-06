<?php
$title = 'Nicht gefunden – Suchly';
require VIEWS . '/partials/head.php';
?>
<div class="page">
<main class="simple">
    <?= wordmark('wordmark-small', baseUrl() . '/') ?>
    <h1>Hoppla.</h1>
    <p><?= e($message) ?></p>
    <p><a class="btn" href="<?= baseUrl() ?>/">Zur Startseite</a></p>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
