<?php
/**
 * An article as the kid's own website. Only the dark bar on top belongs to Suchly.
 * Variables: $article, $ranked (only if scores are visible) + common class variables
 */
$title = decodeStored($article['title']) . ' – ' . decodeStored($article['site_name']);
$fonts = true;
$highlight = !empty($_GET['highlight']) && $hasQuery;

$entry = null;
foreach ($ranked as $candidate) {
    if ($candidate['article']['id'] === $article['id']) {
        $entry = $candidate;
    }
}

$firstName = explode(' ', trim(decodeStored($article['author'])))[0];
$mentionUrl = fn($id) => isset($articles[$id]) ? articleUrl($sessionId, $articles[$id], '', $hasQuery ? ['q' => $query] : []) : null;
$wordCount = count(splitWords(plainText($article['body'])));
$minutes = max(1, (int) round($wordCount / 180));
$incoming = incomingLinks($article['id'], $articles);
$fontCss = ARTICLE_FONTS[$article['font']]['css'];

require VIEWS . '/partials/head.php';
?>
<div class="visit-bar">
    <?php if ($hasQuery): ?>
        <a href="<?= e(url($sessionId, 'search', ['q' => $query])) ?>">← Zurück zu „<?= e($query) ?>“</a>
    <?php else: ?>
        <a href="<?= e(url($sessionId)) ?>">← Zurück zur Suche</a>
    <?php endif; ?>
    <span class="address">Du besuchst gerade: <b><?= e(fullAddress($sessionId, $article)) ?></b></span>
    <?php if ($canSeeScores && $hasQuery): ?>
        <span class="score"><?= $entry ? 'Platz ' . $entry['rank'] . ' · ' . formatPoints($entry['score']) . ' Punkte' : 'Bei dieser Suche nicht gefunden' ?></span>
    <?php endif; ?>
    <?php if ($hasQuery): ?>
        <a href="<?= e(articleUrl($sessionId, $article, '', $highlight ? ['q' => $query] : ['q' => $query, 'highlight' => 1])) ?>"><?= $highlight ? 'Markierung aus' : 'Suchwörter markieren' ?></a>
    <?php endif; ?>
    <?php if (canEditArticle($sessionId, $article)): ?>
        <a class="btn" href="<?= e(articleUrl($sessionId, $article, 'edit')) ?>">Bearbeiten</a>
    <?php endif; ?>
</div>

<?php if (!empty($flashSuccess) || !empty($flashError)): ?>
<div style="max-width:1040px;margin:12px auto 0;padding:0 24px"><?php require VIEWS . '/partials/alerts.php'; ?></div>
<?php endif; ?>

<div class="kid-site" style="--site: <?= e($article['color']) ?>; --font: <?= e($fontCss) ?>">
    <header class="site-header">
        <div class="site-header-inner">
            <span class="logo"><?= e(initial($article['site_name'])) ?></span>
            <span class="name"><?= e(decodeStored($article['site_name'])) ?></span>
        </div>
    </header>

    <div class="site-body">
        <article>
            <h1><?= $highlight ? highlightTerms($article['title'], $terms) : $article['title'] ?></h1>
            <?php if ($article['description'] !== ''): ?>
                <p class="teaser"><?= $highlight ? highlightTerms($article['description'], $terms) : $article['description'] ?></p>
            <?php endif; ?>
            <div class="byline">
                <span>von <?= $article['author'] ?> · <?= $minutes ?> Min. Lesezeit</span>
                <?php if ($article['ai_used'] === 'yes'): ?><span class="ai-label">Mit KI erstellt</span><?php endif; ?>
            </div>

            <?php if ($article['image_url'] !== ''): ?>
            <figure>
                <img src="<?= $article['image_url'] ?>" alt="">
                <?php if ($article['image_author'] !== ''): ?>
                <figcaption>
                    Foto von <?php if ($article['image_author_url'] !== ''): ?><a href="<?= $article['image_author_url'] ?>" target="_blank" rel="noopener"><?= $article['image_author'] ?></a><?php else: ?><?= $article['image_author'] ?><?php endif; ?>
                    auf <a href="https://unsplash.com/?utm_source=suchly&amp;utm_medium=referral" target="_blank" rel="noopener">Unsplash</a>
                </figcaption>
                <?php endif; ?>
            </figure>
            <?php endif; ?>

            <div class="text">
                <?= renderMarkdown($article['body'], $mentionUrl, $highlight ? $terms : []) ?>
            </div>
        </article>

        <aside>
            <h2><?= e($firstName) ?> verweist auf</h2>
            <ul>
                <?php foreach ($article['outgoing_links'] as $id): if (!isset($articles[$id])) continue; $other = $articles[$id]; ?>
                    <li><a href="<?= e($mentionUrl($id)) ?>"><?= e(decodeStored($other['title'])) ?></a><small><?= e(decodeStored($other['site_name'])) ?></small></li>
                <?php endforeach; ?>
                <?php if (empty(array_filter($article['outgoing_links'], fn($id) => isset($articles[$id])))): ?>
                    <li class="muted">Noch keine Verweise.</li>
                <?php endif; ?>
            </ul>

            <h2>Wer verweist hierher?</h2>
            <?php if ($canSeeScores && $session['scoring_rules']['incoming_links']['enabled']): ?>
                <p class="small" style="color:#666;margin:0 0 6px">Jeder Verweis bringt <?= e($firstName) ?> <?= formatPoints($session['scoring_rules']['incoming_links']['points']) ?> Punkte im Ranking.</p>
            <?php endif; ?>
            <ul>
                <?php foreach ($incoming as $id): $other = $articles[$id]; ?>
                    <li><a href="<?= e($mentionUrl($id)) ?>"><?= e(decodeStored($other['title'])) ?></a><small><?= e(decodeStored($other['site_name'])) ?></small></li>
                <?php endforeach; ?>
                <?php if (empty($incoming)): ?>
                    <li class="muted">Noch niemand.</li>
                <?php endif; ?>
            </ul>
        </aside>
    </div>
    <div class="site-footer-line"><?= e(decodeStored($article['site_name'])) ?> · eine Website in der Klasse <?= e($sessionId) ?> auf Suchly</div>
</div>
</body>
</html>
