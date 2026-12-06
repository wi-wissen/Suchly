<?php
/**
 * The kid's ad: search words, bid per click, preview and statistics.
 * Variables: $ad + common class variables ($userArticle is the kid's article)
 */
$title = 'Werbung – Suchly';
$alpine = true;
$settings = $session['ads'];
$preset = AD_PRICE_PRESETS[$settings['price_preset']] ?? AD_PRICE_PRESETS['hobby'];
$remaining = remainingBudget($session, $ad);
$highest = highestBidsByTerm($sessionId, $userArticle['id']);
require VIEWS . '/partials/head.php';
?>
<div class="page">
<header class="results-header" style="padding-bottom:14px;border-bottom:1px solid #ebebeb">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <span style="font-size:18px;color:#555">Werbung</span>
    <span class="toplinks"><span>Werbebudget: <b><?= formatEuro($remaining) ?></b> von <?= formatEuro($settings['budget']) ?></span></span>
</header>
<main class="ads-page">
    <h1>Anzeige für deine Website schalten</h1>
    <?php require VIEWS . '/partials/alerts.php'; ?>

    <div class="ads-cols">
    <form method="post" action="<?= e(url($sessionId, 'ads')) ?>" x-data="{ terms: <?= e(json_encode(implode(' ', array_map(fn($t) => str_contains($t, ' ') ? "\"$t\"" : $t, $ad['terms'])))) ?>, bid: <?= e(json_encode($ad['bid'] ? str_replace('.', ',', sprintf('%.2f', $ad['bid'] / 100)) : '')) ?> }">
        <?= csrfField() ?>
        <h2 class="rule-group">1 · Bei welchen Suchwörtern soll deine Anzeige erscheinen?</h2>
        <p class="muted" style="margin:0 0 8px">Nur wenn jemand nach einem dieser Wörter sucht, kann deine Anzeige oben stehen. Mehrere Wörter mit Leerzeichen trennen.</p>
        <label class="visually-hidden" for="terms">Suchwörter</label>
        <input id="terms" type="text" name="terms" x-model="terms" placeholder="z. B. drache feuer" style="width:100%">

        <h2 class="rule-group">2 · Wie viel zahlst du pro Klick?</h2>
        <p class="muted" style="margin:0 0 8px">Du zahlst nur, wenn jemand auf deine Anzeige klickt. Das höchste Gebot gewinnt den Platz. Übliche Preise beim Thema „<?= e($preset['label']) ?>“: <?= formatEuro($preset['min']) ?> – <?= formatEuro($preset['max']) ?>.</p>
        <label class="inline-form" style="max-width:260px;align-items:center">
            <span class="visually-hidden">Gebot pro Klick in Euro</span>
            <input type="text" name="bid" x-model="bid" inputmode="decimal" placeholder="0,30" style="width:110px;text-align:right"> <span>€ pro Klick</span>
        </label>
        <?php if (!empty($ad['terms'])): ?>
        <div class="rows" style="margin-top:12px">
            <?php foreach ($ad['terms'] as $term): $other = $highest[$term] ?? 0; ?>
                <span>Höchstes Gebot der anderen für <b><?= e($term) ?></b>:
                    <?php if ($other === 0): ?>keins → <b style="color:#137333">du bist allein</b>
                    <?php elseif ($ad['bid'] > $other): ?><?= formatEuro($other) ?> → <b style="color:#137333">du bist vorn</b>
                    <?php else: ?><?= formatEuro($other) ?> → <b class="minus">jemand bietet mehr<?= $ad['bid'] == $other ? ' oder gleich viel' : '' ?></b><?php endif; ?>
                </span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <h2 class="rule-group">3 · So sieht deine Anzeige aus</h2>
        <div class="box" style="padding:12px 14px">
            <b style="display:block;font-size:14px;margin-bottom:6px">Gesponsert</b>
            <div class="result-site"><?= siteIcon($userArticle) ?>
                <span class="site-name"><span><?= e(decodeStored($userArticle['site_name'])) ?></span><small><?= e(displayAddress($sessionId, $userArticle)) ?></small></span></div>
            <h3 style="margin:2px 0;font-size:20px;color:#1a0dab"><?= e(decodeStored($userArticle['title'])) ?></h3>
            <p class="snippet"><?= e(decodeStored($userArticle['description'])) ?></p>
        </div>

        <label class="check" style="margin-top:18px">
            <input type="checkbox" name="active" value="1" <?= $ad['active'] || !$ad['bid'] ? 'checked' : '' ?>>
            <span>Anzeige ist eingeschaltet</span>
        </label>
        <div class="save-bar">
            <button class="btn btn-primary" type="submit">Speichern</button>
            <a class="btn" href="<?= e(url($sessionId)) ?>">Abbrechen</a>
        </div>
    </form>

    <aside>
        <div class="box">
            <h2>Dein Werbebudget</h2>
            <div class="budget"><?= formatEuro($remaining) ?></div>
            <p class="muted small" style="margin:0">von <?= formatEuro($settings['budget']) ?> · ausgegeben: <?= formatEuro($ad['spent']) ?></p>
        </div>
        <div class="box">
            <h2>Statistik</h2>
            <div class="stats">
                <div><b><?= (int) $ad['impressions'] ?></b><span>gezeigt</span></div>
                <div><b><?= (int) $ad['clicks'] ?></b><span>Klicks</span></div>
                <div><b><?= formatEuro($ad['spent']) ?></b><span>bezahlt</span></div>
            </div>
        </div>
        <div class="box">
            <h2>So funktioniert Werbung</h2>
            <ol style="margin:0;padding-left:18px;line-height:1.6;color:#555">
                <li>Alle starten mit dem gleichen Werbebudget: <?= formatEuro($settings['budget']) ?>.</li>
                <li>Pro Suche gibt es höchstens <?= (int) $settings['max_per_search'] ?> Anzeigen. Wer mehr bietet, steht oben.</li>
                <li>Jeder Klick auf deine Anzeige kostet dein Gebot.</li>
                <li>Ist das Budget aufgebraucht, verschwindet die Anzeige.</li>
                <li>Klicks auf die eigene Anzeige zählen nicht.</li>
                <li>Anzeigen bringen keine Punkte im Ranking.</li>
            </ol>
        </div>
    </aside>
    </div>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
