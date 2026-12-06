<?php
/**
 * "Warum diese Anzeige?"
 * Variables: $ad, $adArticle, $organicRank, $matchedTerms, $closable
 */
$name = decodeStored($adArticle['author']);
?>
<div class="panel-head">
    <h2>Warum diese Anzeige?</h2>
    <?php if (!empty($closable)): ?>
        <button class="panel-close" type="button" @click="sel = null" aria-label="Schließen">×</button>
    <?php endif; ?>
</div>
<p style="margin:10px 0"><?= e($name) ?> hat für <?= count($matchedTerms) === 1 ? 'das Suchwort' : 'die Suchwörter' ?>
    <b><?= e(implode(', ', $matchedTerms)) ?></b> geboten: <b><?= formatEuro($ad['bid']) ?> pro Klick</b>.
    <?= $adIndex === 0 ? 'Das war das höchste Gebot.' : 'Das war das zweithöchste Gebot.' ?></p>
<p style="margin:0 0 10px">Punkte spielen bei Anzeigen keine Rolle.
    <?php if ($organicRank): ?>Ohne Anzeige stünde der Artikel auf <b>Platz <?= $organicRank ?></b>.<?php else: ?>Ohne Anzeige käme der Artikel bei dieser Suche gar nicht vor.<?php endif; ?></p>
<p class="muted" style="margin:0">Jeder Klick kostet <?= formatEuro($ad['bid']) ?> vom Werbebudget. Ist es aufgebraucht, verschwindet die Anzeige.</p>
