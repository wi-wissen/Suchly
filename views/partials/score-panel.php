<?php
/**
 * "Über dieses Ergebnis": how the points of one result come about.
 * Variables: $entry, $ranked, $session, $closable
 */
$b = $entry['breakdown'];
$rules = $session['scoring_rules'];
$termColumns = $rules['title_match']['enabled'] || $rules['keyword_in_text']['enabled'];
?>
<div class="panel-head">
    <h2>Über dieses Ergebnis</h2>
    <?php if (!empty($closable)): ?>
        <button class="panel-close" type="button" @click="sel = null" aria-label="Schließen">×</button>
    <?php endif; ?>
</div>
<p class="muted" style="margin:2px 0 12px"><?= e(decodeStored($entry['article']['site_name'])) ?> · <b style="color:#222">Platz <?= $entry['rank'] ?></b></p>

<?php if (!empty($b['terms'])): ?>
<table class="term-table">
    <thead><tr><th>Suchwort</th><th>Punkte im Einzelnen</th><th>Summe</th></tr></thead>
    <tbody>
    <?php foreach ($b['terms'] as $term => $termResult): ?>
        <tr>
            <td><b><?= e($term) ?></b></td>
            <td>
                <?php foreach ($termResult['items'] as $item): ?>
                    <div class="<?= $item['points'] < 0 ? 'minus' : '' ?>"><?= e($item['label']) ?>: <?= e($item['detail']) ?></div>
                <?php endforeach; ?>
            </td>
            <td class="<?= $termResult['subtotal'] < 0 ? 'minus' : '' ?>"><?= signedPoints($termResult['subtotal']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!empty($b['general'])): ?>
<div class="divider"></div>
<div class="rows">
    <?php foreach ($b['general'] as $item): ?>
        <span class="row <?= $item['points'] < 0 ? 'minus' : '' ?>">
            <span><?= e($item['label']) ?> <span class="muted small"><?= e($item['detail']) ?></span></span>
            <span><?= signedPoints($item['points']) ?></span>
        </span>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<div class="total"><span>Gesamt</span><span><?= formatPoints($entry['score']) ?> Punkte</span></div>

<div class="tip">
    <?php foreach (rankingTips($entry, $ranked, $rules) as $tip): ?>
        <p><?= e($tip) ?></p>
    <?php endforeach; ?>
</div>
