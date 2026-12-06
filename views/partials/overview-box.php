<?php
/**
 * Overview box above the results: stored AI overview, a placeholder while the AI overview is being created,
 * or the sentence collector.
 * Variables: $aiSummary, $aiPending, $aiNotice, $sentences, $sourceUrls + common class variables
 */
$aiPending = $aiPending ?? false;
?>
<?php if ($aiPending): ?>
    <?php /* Placeholder: the script below fetches the AI overview, so the results show up right away. */ ?>
    <section class="overview" id="overview-box" aria-label="Übersicht" aria-busy="true"
             data-url="<?= e(url($sessionId, 'overview', ['q' => $query])) ?>" data-csrf="<?= e(csrfToken()) ?>">
        <div class="overview-head"><?= sparkleIcon() ?> KI-Übersicht</div>
        <div class="overview-loading">
            <span></span><span></span><span style="width:60%"></span>
            <small>Die KI-Übersicht wird erstellt …</small>
        </div>
    </section>
    <script>
    (async () => {
        const box = document.getElementById('overview-box');
        const form = new FormData();
        form.append('csrf', box.dataset.csrf);
        form.append('back', 'async');
        try {
            const response = await fetch(box.dataset.url, { method: 'POST', body: form });
            box.outerHTML = (await response.json()).html;
        } catch (e) {
            box.querySelector('.overview-loading').innerHTML = '<small>Die KI-Übersicht konnte nicht geladen werden. Lade die Seite neu.</small>';
        }
    })();
    </script>
<?php elseif ($aiSummary || !empty($sentences)): ?>
    <section class="overview" id="overview-box" aria-label="Übersicht">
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
