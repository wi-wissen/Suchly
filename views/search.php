<?php
/**
 * Results page ("Alle"): ads, overview, results, and – if released – the points panel on the right.
 * Variables: $ranked, $ads, $sentences, $aiSummary, $aiNotice + common class variables
 */
$title = $query . ' – Suchly';
$alpine = true;
$activeTab = 'search';

$isDefaultQuery = $terms === parseQuery($session['default_query']);
$ranks = [];
foreach ($ranked as $entry) {
    $ranks[$entry['article']['id']] = $entry['rank'];
}

// Source links for the overview: [1] [2] [3]
$sourceUrls = [];
foreach (array_slice($ranked, 0, OVERVIEW_SOURCES) as $i => $entry) {
    $sourceUrls[$i + 1] = resultUrl($sessionId, $entry['article'], $query);
}
if ($aiSummary) {
    $sourceUrls = [];
    foreach ($aiSummary['article_ids'] as $i => $id) {
        if (isset($articles[$id])) {
            $sourceUrls[$i + 1] = resultUrl($sessionId, $articles[$id], $query);
        }
    }
}

require VIEWS . '/partials/head.php';
?>
<div class="page" x-data="{ sel: null }">
<?php require VIEWS . '/partials/results-header.php'; ?>
<?= resultTabs($sessionId, $query, 'search', $canSeeScores) ?>

<div class="results-layout">
<main class="results-main">
    <p class="result-stats">
        Ungefähr <?= count($ranked) ?> <?= count($ranked) === 1 ? 'Ergebnis' : 'Ergebnisse' ?>
        <?php if ($isDefaultQuery): ?>
            · Standardsuche eurer Klasse
        <?php else: ?>
            · <a href="<?= e(url($sessionId, 'search')) ?>">zurück zur Standardsuche</a>
        <?php endif; ?>
    </p>

    <?php require VIEWS . '/partials/alerts.php'; ?>

    <?php if (!empty($ads)): ?>
    <section class="sponsored" aria-label="Gesponsert">
        <b>Gesponsert</b>
        <?php foreach ($ads as $adIndex => $ad): $adArticle = $articles[$ad['article_id']]; $key = 'ad-' . $adArticle['id']; ?>
        <div class="result" :class="sel === '<?= $key ?>' && 'selected'">
            <div class="result-site">
                <?= siteIcon($adArticle) ?>
                <span class="site-name"><span><?= e(decodeStored($adArticle['site_name'])) ?></span><small><?= e(displayAddress($sessionId, $adArticle)) ?></small></span>
                <?php if ($canSeeScores): ?>
                    <button class="chip" type="button" @click="sel = sel === '<?= $key ?>' ? null : '<?= $key ?>'" :aria-expanded="sel === '<?= $key ?>'">Anzeige · <?= formatEuro($ad['bid']) ?> pro Klick ▾</button>
                <?php endif; ?>
            </div>
            <h3><a href="<?= e(url($sessionId, 'ad/' . $adArticle['id'], ['q' => $query])) ?>"><?= e(decodeStored($adArticle['title'])) ?></a></h3>
            <p class="snippet"><?= e(decodeStored($adArticle['description'])) ?: snippet($adArticle, $terms) ?></p>
            <?php if ($canSeeScores): ?>
            <div class="inline-details" x-show="sel === '<?= $key ?>'" x-cloak>
                <div class="panel"><?php $closable = false; $organicRank = $ranks[$adArticle['id']] ?? null; $matchedTerms = array_values(array_intersect($ad['terms'], $terms)); require VIEWS . '/partials/ad-panel.php'; ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if (!empty($ranked) && ($aiSummary || !empty($sentences))): ?>
    <section class="overview" aria-label="Übersicht">
        <div class="overview-head">
            <?= sparkleIcon() ?>
            <?= $aiSummary ? 'KI-Übersicht' : 'Übersicht' ?>
            <a href="<?= e(url($sessionId, 'overview', ['q' => $query])) ?>">Wie ist das entstanden?</a>
        </div>
        <?php if ($aiSummary): ?>
            <p><?= renderCitations($aiSummary['text'], $sourceUrls) ?></p>
            <div class="overview-cache">
                <span>Gespeicherte Antwort vom <?= e(date('d.m. \u\m H:i', strtotime($aiSummary['created_at']))) ?> Uhr. Seitdem können sich die Artikel und die Rangliste geändert haben.</span>
                <?php if ($isAdmin && !$isDemo && aiEnabled($session)): ?>
                    <form method="post" action="<?= e(url($sessionId, 'overview', ['q' => $query])) ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="back" value="search">
                        <button class="btn btn-small" type="submit" <?= aiRemainingToday($session) <= 0 ? 'disabled' : '' ?>>Neu erzeugen</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p><?php foreach ($sentences as $s): ?><?= boldTerms(e($s['text']), $terms) ?> <a class="cite" href="<?= e($sourceUrls[$s['number']]) ?>"><?= $s['number'] ?></a> <?php endforeach; ?></p>
            <?php if (!empty($aiNotice)): ?><p class="overview-cache">KI-Übersicht nicht erstellt: <?= e($aiNotice) ?></p><?php endif; ?>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if (empty($ranked)): ?>
        <div class="empty">
            <p>Zu <b><?= e($query) ?></b> wurde kein Artikel gefunden.</p>
            <p class="muted">Tipps: Achte auf die Rechtschreibung. Probier ein anderes oder kürzeres Suchwort.
            <?php if (empty($articles)): ?><br>In dieser Klasse gibt es noch keine Artikel.<?php endif; ?></p>
        </div>
    <?php endif; ?>

    <?php foreach ($ranked as $entry):
        $article = $entry['article'];
        $key = 'r-' . $article['id'];
        $isSpam = $entry['breakdown']['penalty'] < 0;
    ?>
    <div class="result" :class="sel === '<?= $key ?>' && 'selected'">
        <div class="result-site">
            <?= siteIcon($article) ?>
            <span class="site-name"><span><?= e(decodeStored($article['site_name'])) ?></span><small><?= e(displayAddress($sessionId, $article)) ?></small></span>
            <?php if ($isSpam): ?><span class="badge badge-spam">Spam-Verdacht</span><?php endif; ?>
            <?php if ($article['ai_used'] === 'yes'): ?><span class="badge badge-ai">Mit KI erstellt</span><?php endif; ?>
            <?php if ($canSeeScores): ?>
                <button class="chip" type="button" @click="sel = sel === '<?= $key ?>' ? null : '<?= $key ?>'" :aria-expanded="sel === '<?= $key ?>'">Platz <?= $entry['rank'] ?> · <?= formatPoints($entry['score']) ?> Punkte ▾</button>
            <?php endif; ?>
        </div>
        <h3><a href="<?= e(resultUrl($sessionId, $article, $query)) ?>"><?= e(decodeStored($article['title'])) ?></a></h3>
        <p class="snippet"><span class="author"><?= e(shortAuthor($article['author'])) ?> – </span><?= snippet($article, $terms) ?></p>
        <?php if (!empty($entry['breakdown']['missing']) && count($terms) > 1): ?>
            <p class="missing">Fehlt: <?php foreach ($entry['breakdown']['missing'] as $i => $m): ?><?= $i ? ', ' : '' ?><s><?= e($m) ?></s><?php endforeach; ?></p>
        <?php endif; ?>
        <?php if ($canSeeScores): ?>
        <div class="inline-details" x-show="sel === '<?= $key ?>'" x-cloak>
            <div class="panel"><?php $closable = false; require VIEWS . '/partials/score-panel.php'; ?></div>
        </div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (!empty($ranked)): ?>
    <div class="results-end">
        <?= wordmark() ?>
        <span>Das waren alle Artikel zu dieser Suche.</span>
    </div>
    <?php endif; ?>
</main>

<?php if ($canSeeScores && !empty($ranked)): ?>
<aside class="side" aria-label="Erklärung zum Ranking">
    <div class="panel">
        <div x-show="sel === null">
            <h2>So rankt Suchly</h2>
            <p class="muted" style="margin:0 0 14px">
                <?= $session['show_scores'] ? 'Regeln in eurer Klasse · freigegeben von eurer Lehrer:in' : 'Nur du als Lehrer:in siehst die Punkte. Freigeben im Lehrer:in-Bereich.' ?>
            </p>
            <div class="rows">
                <?php foreach ($session['scoring_rules'] as $key => $rule): if (!$rule['enabled']) continue; [$label, $value] = ruleSummary($key, $rule); ?>
                    <span class="row"><span><?= e($label) ?></span><b class="<?= str_starts_with($value, '−') ? 'minus' : '' ?>"><?= e($value) ?></b></span>
                <?php endforeach; ?>
            </div>
            <p style="margin:16px 0 0;padding-top:14px;border-top:1px solid #ebebeb" class="muted">Klick bei einem Ergebnis auf seine <b style="color:#222">Punkte</b>, dann siehst du hier, wie sie zustande kommen.</p>
            <a href="<?= e(url($sessionId, 'ranking', ['q' => $query])) ?>" style="display:block;margin-top:12px">Alle Artikel in der Rangliste vergleichen →</a>
        </div>

        <?php foreach ($ads as $adIndex => $ad): $adArticle = $articles[$ad['article_id']]; ?>
        <div x-show="sel === 'ad-<?= $adArticle['id'] ?>'" x-cloak>
            <?php $closable = true; $organicRank = $ranks[$adArticle['id']] ?? null; $matchedTerms = array_values(array_intersect($ad['terms'], $terms)); require VIEWS . '/partials/ad-panel.php'; ?>
        </div>
        <?php endforeach; ?>

        <?php foreach ($ranked as $entry): ?>
        <div x-show="sel === 'r-<?= $entry['article']['id'] ?>'" x-cloak>
            <?php $closable = true; require VIEWS . '/partials/score-panel.php'; ?>
        </div>
        <?php endforeach; ?>
    </div>
</aside>
<?php endif; ?>
</div>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
