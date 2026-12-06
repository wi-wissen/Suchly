<?php
/**
 * Start of every page. Variables: $title, optional $bodyClass, $fonts (load website fonts), $alpine (load Alpine.js).
 */
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Suchly') ?></title>
    <link rel="icon" href="<?= baseUrl() ?>/favicon.svg" type="image/svg+xml">
    <link rel="icon" href="<?= baseUrl() ?>/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="<?= baseUrl() ?>/apple-touch-icon.png">
    <link rel="manifest" href="<?= baseUrl() ?>/site.webmanifest">
    <link rel="stylesheet" href="<?= baseUrl() ?>/style.css?v=4">
<?php if (!empty($fonts)): ?>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=fraunces:400,700|inter:400,700|comic-neue:400,700|courier-prime:400,700">
<?php endif; ?>
<?php if (!empty($alpine)): ?>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
<?php endif; ?>
    <style>[x-cloak]{display:none !important}</style>
</head>
<body class="<?= e($bodyClass ?? '') ?>">
