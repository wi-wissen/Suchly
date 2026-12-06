<?php
/**
 * "Wie ist das entstanden?": shows step by step how the overview above the results was made.
 * Tab "collector" (Satz-Sammler, always) and tab "ai" (language model, if configured or already created).
 */
$title = 'Wie ist die Übersicht entstanden? – Suchly';
$tab = ($_GET['tab'] ?? ($aiSummary ? 'ai' : 'collector')) === 'ai' ? 'ai' : 'collector';
$sources = array_slice($ranked, 0, OVERVIEW_SOURCES);
$firstName = fn($article) => explode(' ', trim(decodeStored($article['author'])))[0];
$sourceUrls = [];
foreach ($sources as $i => $entry) {
    $sourceUrls[$i + 1] = resultUrl($sessionId, $entry['article'], $query);
}
require VIEWS . '/partials/head.php';
?>
<div class="page">
<header class="results-header" style="padding-bottom:14px;border-bottom:1px solid #ebebeb">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <a href="<?= e(url($sessionId, 'search', ['q' => $query])) ?>">← Zurück zu den Ergebnissen</a>
</header>
<main class="explain">
    <h1>So ist die Übersicht entstanden</h1>
    <?php require VIEWS . '/partials/alerts.php'; ?>

    <nav class="subtabs" aria-label="Verfahren">
        <a href="<?= e(url($sessionId, 'overview', ['q' => $query, 'tab' => 'collector'])) ?>" class="<?= $tab === 'collector' ? 'active' : '' ?>">Satz-Sammler (ohne KI)</a>
        <a href="<?= e(url($sessionId, 'overview', ['q' => $query, 'tab' => 'ai'])) ?>" class="<?= $tab === 'ai' ? 'active' : '' ?>">Sprachmodell (echte KI)</a>
    </nav>

    <?php if ($tab === 'collector'): ?>
        <p>Hier denkt sich niemand etwas aus. Suchly folgt einer einfachen Regel – und du kannst jeden Schritt nachprüfen.</p>

        <h2 class="rule-group">Schritt 1 · Die Suchanfrage</h2>
        <p><b><?= e($query) ?></b> – Suchwörter: <?= e(implode(', ', $terms)) ?></p>

        <h2 class="rule-group">Schritt 2 · Die Regel</h2>
        <p>Nimm die <?= OVERVIEW_SOURCES ?> bestplatzierten Artikel. Zähle in jedem Satz die Suchwörter. Nimm aus jedem Artikel den Satz mit den meisten Treffern.</p>

        <h2 class="rule-group">Schritt 3 · Sätze zählen</h2>
        <?php foreach ($sources as $i => $entry):
            $hits = sentenceHits($entry['article'], $terms);
            $best = max(array_column($hits, 'hits') ?: [0]);
            $bestIndex = array_search($best, array_column($hits, 'hits'));
            $shown = 0;
        ?>
            <div class="source">
                <b>[<?= $i + 1 ?>] <?= e($firstName($entry['article'])) ?> · Platz <?= $entry['rank'] ?></b> –
                <a href="<?= e($sourceUrls[$i + 1]) ?>"><?= e(decodeStored($entry['article']['title'])) ?></a>
                <div class="rows" style="margin-top:8px">
                <?php foreach ($hits as $j => $sentence): if ($shown >= 4) break; if ($sentence['hits'] === 0 && $j > $bestIndex + 1) continue; $shown++; ?>
                    <span class="row">
                        <span><?= boldTerms(e($sentence['text']), $terms) ?></span>
                        <?php if ($best > 0 && $j === $bestIndex): ?>
                            <b style="white-space:nowrap;color:#137333"><?= $sentence['hits'] ?> Treffer ✓</b>
                        <?php else: ?>
                            <span class="muted" style="white-space:nowrap"><?= $sentence['hits'] ?> Treffer</span>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($sources)): ?><p class="muted">Zu dieser Suche gibt es keine Treffer.</p><?php endif; ?>

        <h2 class="rule-group">Schritt 4 · Das Ergebnis</h2>
        <div class="overview">
            <p><?php foreach ($sentences as $s): ?><?= boldTerms(e($s['text']), $terms) ?> <a class="cite" href="<?= e($sourceUrls[$s['number']]) ?>"><?= $s['number'] ?></a> <?php endforeach; ?></p>
        </div>
        <p class="muted">Achtung: Wer im Ranking oben steht, bestimmt, was in der Übersicht steht. Alle anderen Artikel kommen gar nicht vor.</p>

    <?php else: ?>
        <p>Die KI weiß nichts über eure Klasse. Sie bekommt nur das, was hier steht, und schreibt daraus einen neuen Text.</p>

        <?php if (!$aiSummary): ?>
            <div class="alert alert-info">
                Zu dieser Suche gibt es noch keine KI-Übersicht.
                <?php if (!aiConfigured()): ?>
                    Auf diesem Server ist keine KI eingerichtet. Deshalb zeigt Suchly die Übersicht vom Satz-Sammler.
                <?php elseif (!aiEnabled($session)): ?>
                    Die KI ist für diese Klasse ausgeschaltet. <?= $isAdmin ? 'Du kannst sie im Lehrer:in-Bereich unter „Übersicht“ einschalten.' : 'Nur die Lehrer:in kann sie einschalten.' ?>
                <?php elseif (!$isAdmin): ?>
                    Nur die Lehrer:in kann eine KI-Übersicht erzeugen.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <h2 class="rule-group">Schritt 1 · Die Suchanfrage</h2>
        <p><b><?= e($aiSummary['query'] ?? $query) ?></b></p>

        <h2 class="rule-group">Schritt 2 · Die <?= OVERVIEW_SOURCES ?> bestplatzierten Artikel werden gelesen</h2>
        <?php foreach ($sources as $i => $entry): ?>
            <div class="source"><b>[<?= $i + 1 ?>] <?= e($firstName($entry['article'])) ?> · Platz <?= $entry['rank'] ?></b> –
                <a href="<?= e($sourceUrls[$i + 1]) ?>"><?= e(decodeStored($entry['article']['title'])) ?></a></div>
        <?php endforeach; ?>
        <p class="muted small">Jeder Artikel wird nach <?= AI_MAX_ARTICLE_CHARS ?> Zeichen abgeschnitten.</p>

        <h2 class="rule-group">Schritt 3 · Der Auftrag an die KI (Prompt)</h2>
        <div class="prompt"><?= e($aiSummary['prompt'] ?? aiPrompt()) ?></div>

        <h2 class="rule-group">Schritt 4 · Die Antwort der KI</h2>
        <?php if ($aiSummary): ?>
            <div class="overview"><p><?= renderCitations($aiSummary['text'], $sourceUrls) ?></p></div>
            <p class="muted small">Erstellt am <?= e(date('d.m. \u\m H:i', strtotime($aiSummary['created_at']))) ?> Uhr · Modell: <?= e($aiSummary['model']) ?></p>
        <?php else: ?>
            <p class="muted">Noch keine Antwort.</p>
        <?php endif; ?>

        <?php if ($isAdmin && aiEnabled($session) && !$isDemo && !empty($ranked)): ?>
            <form method="post" action="<?= e(url($sessionId, 'overview', ['q' => $query])) ?>" class="save-bar">
                <?= csrfField() ?>
                <button class="btn btn-primary" type="submit" <?= aiRemainingToday($session) <= 0 ? 'disabled' : '' ?>><?= $aiSummary ? 'Neu erzeugen' : 'KI-Übersicht erzeugen' ?></button>
                <span class="muted small">Nur für Lehrer:innen sichtbar · heute noch <?= aiRemainingToday($session) ?> von <?= aiDailyLimit() ?></span>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</main>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
