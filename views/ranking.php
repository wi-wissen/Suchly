<?php
/**
 * Ranking tab: all results in a table with one column per active rule.
 * Only visible if the teacher released the points (or for the teacher).
 */
$title = $query . ' – Rangliste – Suchly';
$alpine = true;
$activeTab = 'ranking';
$labels = ruleShortLabels();
$activeRules = array_keys(array_filter($session['scoring_rules'], fn($rule) => $rule['enabled']));
$maxScore = max(1, ...array_map(fn($entry) => $entry['score'], $ranked ?: [['score' => 1]]));
require VIEWS . '/partials/head.php';
?>
<div class="page" x-data="{ beamer: false }" :class="beamer && 'beamer-mode'">
<div x-show="!beamer"><?php require VIEWS . '/partials/results-header.php'; ?></div>
<div x-show="!beamer"><?= resultTabs($sessionId, $query, 'ranking', $canSeeScores) ?></div>
<main class="ranking">
    <div class="ranking-top">
        <p>Alle <?= count($ranked) ?> Treffer für <b><?= e($query) ?></b>, sortiert nach Punkten. Jede Spalte ist eine Regel eurer Klasse.</p>
        <button class="btn" type="button" @click="beamer = !beamer" x-text="beamer ? 'Beamer-Ansicht beenden' : 'Für den Beamer vergrößern'">Für den Beamer vergrößern</button>
    </div>
    <div class="table-wrap">
    <table class="rank-table">
        <thead>
            <tr>
                <th>Platz</th>
                <th>Artikel</th>
                <?php foreach ($activeRules as $rule): ?><th><?= e($labels[$rule]) ?></th><?php endforeach; ?>
                <th>Gesamt</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($ranked as $entry): $sums = pointsByRule($entry['breakdown']); ?>
            <tr>
                <td><?= $entry['rank'] ?></td>
                <td>
                    <a href="<?= e(resultUrl($sessionId, $entry['article'], $query)) ?>"><?= e(decodeStored($entry['article']['title'])) ?></a>
                    <div class="muted small"><?= e(decodeStored($entry['article']['site_name'])) ?></div>
                </td>
                <?php foreach ($activeRules as $rule): $p = $sums[$rule] ?? 0; ?>
                    <td class="<?= $p == 0 ? 'zero' : ($p < 0 ? 'minus' : '') ?>"><?= signedPoints($p) ?></td>
                <?php endforeach; ?>
                <td class="sum">
                    <span class="bar"><span style="width:<?= max(0, round($entry['score'] / $maxScore * 90)) ?>px"></span><?= formatPoints($entry['score']) ?></span>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php if (empty($ranked)): ?><p class="empty">Zu <b><?= e($query) ?></b> wurde kein Artikel gefunden.</p><?php endif; ?>
</main>
<div x-show="!beamer"><?php require VIEWS . '/partials/footer.php'; ?></div>
</div>
</body>
</html>
