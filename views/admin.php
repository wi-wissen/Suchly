<?php
/**
 * Teacher area with a menu on the left: class, ranking rules, ads, overview, articles.
 * Variables: $tab, ($ranked for rules), ($allAds for ads) + common class variables
 */
$title = 'Lehrer:in-Bereich – Suchly';
$alpine = true;
$rules = $session['scoring_rules'];
$menu = ['class' => 'Klasse', 'rules' => 'Ranking-Regeln', 'ads' => 'Werbung', 'overview' => 'Übersicht', 'articles' => 'Artikel'];
$readonly = $isDemo ? 'disabled' : '';

/**
 * One rule line with checkbox and number inputs.
 * $fields: list of [setting, label before, label after]
 */
$ruleRow = function ($key, $name, $description, $fields, $isNew = false) use ($rules, $readonly) {
    $rule = $rules[$key];
    ?>
    <div class="settings-row <?= $rule['enabled'] ? '' : 'disabled' ?>">
        <label class="check">
            <input type="checkbox" name="rules[<?= $key ?>][enabled]" value="1" <?= $rule['enabled'] ? 'checked' : '' ?> <?= $readonly ?>>
            <span><span class="name"><?= e($name) ?></span><?php if ($isNew): ?> <span class="badge" style="color:#1967d2">neu</span><?php endif; ?>
                <span class="desc" style="display:block"><?= e($description) ?></span></span>
        </label>
        <span class="inputs">
            <?php foreach ($fields as [$setting, $before, $after]): ?>
                <label><?= e($before) ?>
                    <input type="text" inputmode="decimal" name="rules[<?= $key ?>][<?= $setting ?>]" value="<?= e(formatPoints($rule[$setting])) ?>" aria-label="<?= e($name . ': ' . trim($before . ' ' . $after)) ?>" <?= $readonly ?>>
                    <?= e($after) ?></label>
            <?php endforeach; ?>
        </span>
    </div>
    <?php
};

require VIEWS . '/partials/head.php';
?>
<div class="page">
<header class="admin-top">
    <?= wordmark('wordmark-small', url($sessionId)) ?>
    <span class="title">Lehrer:in-Bereich</span>
    <nav class="toplinks">
        <a href="<?= e(url($sessionId, 'search')) ?>">Zur Suche der Klasse</a>
        <form method="post" action="<?= e(url($sessionId, 'admin/logout')) ?>">
            <?= csrfField() ?>
            <button class="link-button" type="submit">Abmelden</button>
        </form>
    </nav>
</header>

<div class="admin-layout">
    <nav class="admin-menu" aria-label="Bereiche">
        <?php foreach ($menu as $key => $label): ?>
            <a href="<?= e(url($sessionId, 'admin', ['tab' => $key])) ?>" class="<?= $tab === $key ? 'active' : '' ?>" <?= $tab === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <main class="admin-content">
        <?php if ($isDemo): ?>
            <div class="alert alert-info">Das ist die Demo. Du kannst dir alles ansehen, aber nichts ändern.</div>
        <?php endif; ?>
        <?php require VIEWS . '/partials/alerts.php'; ?>

        <?php if ($tab === 'class'): ?>
            <h1>Klasse</h1>
            <p class="lead"><?= $isDemo ? 'Die Demo wird nie gelöscht.' : 'Wird heute Nacht automatisch gelöscht.' ?></p>
            <form method="post" action="<?= e(url($sessionId, 'admin/update')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="tab" value="class">
                <div class="field">
                    <span>Klassen-Code</span>
                    <div><b style="font:bold 28px 'Courier New',monospace;letter-spacing:3px"><?= e($sessionId) ?></b>
                        <span class="muted" style="margin-left:12px"><?= e(siteHost() . baseUrl() . '/' . $sessionId) ?></span>
                        <?php if (!$isDemo): ?><a style="margin-left:12px" href="<?= e(url($sessionId, 'created')) ?>">Groß zeigen</a><?php endif; ?></div>
                </div>
                <div class="release">
                    <label class="check">
                        <input type="checkbox" name="show_scores" value="1" <?= $session['show_scores'] ? 'checked' : '' ?> <?= $readonly ?>>
                        <span><b>Punkte für die Klasse freigeben</b><br>
                        <span class="muted">Aus: Suchly sieht aus wie eine normale Suchmaschine. An: Die Kinder sehen bei jedem Ergebnis Platz und Punkte, die Erklärung dazu und die Rangliste. Welche Regeln zählen, stellst du unter „Ranking-Regeln“ ein.</span></span>
                    </label>
                </div>
                <label class="field">
                    <span>Thema</span>
                    <input type="text" name="topic" value="<?= e($session['topic']) ?>" maxlength="60" <?= $readonly ?>>
                </label>
                <label class="field">
                    <span>Standardsuche <span class="muted" style="font-weight:normal">– steht schon im Suchfeld, die Kinder können sie ändern. Wörter in „…“ werden als Ganzes gesucht.</span></span>
                    <input type="text" name="default_query" value="<?= e($session['default_query']) ?>" maxlength="120" <?= $readonly ?>>
                </label>
                <h2 class="rule-group">Aufgabe im Editor <small>– die Kinder sehen eine Checkliste</small></h2>
                <div class="settings-row">
                    <span>Mindestanzahl Sätze</span>
                    <span class="inputs"><input type="number" name="min_sentences" min="0" max="50" value="<?= (int) $session['checklist']['min_sentences'] ?>" aria-label="Mindestanzahl Sätze" <?= $readonly ?>></span>
                </div>
                <div class="settings-row">
                    <span>Mindestanzahl Verweise auf Mitschüler:innen</span>
                    <span class="inputs"><input type="number" name="min_links" min="0" max="20" value="<?= (int) $session['checklist']['min_links'] ?>" aria-label="Mindestanzahl Verweise" <?= $readonly ?>></span>
                </div>
                <div class="save-bar"><button class="btn btn-primary" type="submit" <?= $readonly ?>>Speichern</button></div>
            </form>
        <?php endif; ?>

        <?php if ($tab === 'rules'): ?>
            <h1>Ranking-Regeln</h1>
            <p class="lead"><?= $session['show_scores'] ? 'Die Punkte sind für die Klasse freigegeben.' : 'Die Punkte sind für die Klasse noch nicht freigegeben (siehe „Klasse“). Nur du siehst sie.' ?> Tipp: Schaltet die Regeln Stunde für Stunde dazu. So sieht die Klasse, was jede Regel verändert.</p>
            <div class="admin-cols">
            <form method="post" action="<?= e(url($sessionId, 'admin/update')) ?>" x-data @change="$el.requestSubmit()">
                <?= csrfField() ?>
                <input type="hidden" name="tab" value="rules">

                <h2 class="rule-group">Schritt 1 · Suchwörter <small>– zählt für jedes Suchwort einzeln</small></h2>
                <?php
                $ruleRow('title_match', 'Suchwort in Überschrift', 'Für jedes Suchwort, das im Titel vorkommt', [['points', '', 'Pkt.']]);
                $ruleRow('keyword_in_text', 'Suchwort im Text', 'Pro Vorkommen eines Suchworts im Text. Höchstens 0 = ohne Grenze.', [['points', '', 'Pkt.'], ['max_count', 'höchstens', '× je Wort']]);
                $ruleRow('keyword_density', 'Keyword-Dichte', 'Suchwörter ÷ alle Wörter × Faktor. Beispiel: 5 % × 50 = 2,5 Pkt.', [['points', 'Faktor', '']]);
                ?>

                <h2 class="rule-group">Schritt 2 · Gestaltung</h2>
                <?php
                $ruleRow('has_image', 'Bild vorhanden', 'Einmal, wenn ein Titelbild eingebunden ist', [['points', '', 'Pkt.']]);
                $ruleRow('optimal_length', 'Optimale Textlänge', 'Volle Punkte bei der Ziel-Wortanzahl, 0,1 Pkt. weniger je Wort Abweichung', [['target', 'Ziel', 'Wörter'], ['points', '', 'Pkt.']]);
                ?>

                <h2 class="rule-group">Schritt 3 · Verweise</h2>
                <?php
                $ruleRow('incoming_links', 'Eingehende Verweise', 'Pro Verweis von einem anderen Artikel auf diesen', [['points', '', 'Pkt.']]);
                $ruleRow('outgoing_links', 'Ausgehende Verweise', 'Pro Verweis auf einen anderen Artikel', [['points', '', 'Pkt.']]);
                $ruleRow('weighted_incoming_links', 'Gewichtete Verweise', 'Jeder eingehende Verweis bringt einen Anteil der Punkte des verweisenden Artikels (Faktor in %)', [['points', '', '%']]);
                ?>

                <h2 class="rule-group">Schritt 4 · Spam-Filter</h2>
                <?php
                $ruleRow('keyword_stuffing_penalty', 'Suchwort-Spam-Strafe', 'Bestraft aneinandergereihte Suchwörter wie „Drache Drache Drache“. Pro Wiederholung.', [['points', '', 'Pkt. Abzug']]);
                $ruleRow('keyword_share_penalty', 'Zu viele Suchwörter', 'Abzug, wenn ein Suchwort mehr als diesen Anteil aller Wörter ausmacht', [['threshold', 'ab', '%'], ['points', '', 'Pkt. Abzug']], true);
                $ruleRow('repeated_sentences_penalty', 'Wiederholte Sätze', 'Abzug für jede Wiederholung desselben Satzes', [['points', '', 'Pkt. je Wiederholung']], true);
                ?>
                <div class="save-bar">
                    <button class="btn btn-primary" type="submit" <?= $readonly ?>>Speichern</button>
                    <span class="muted small">Änderungen werden sofort gespeichert.</span>
                </div>
            </form>

            <aside class="preview-box">
                <div class="panel">
                    <h2 style="font-size:16px;font-weight:bold">So sieht die Rangliste gerade aus</h2>
                    <p class="muted small" style="margin:4px 0 0">Für „<?= e($query) ?>“. Ändert sich sofort, wenn du eine Regel umschaltest.</p>
                    <ol class="preview-list">
                        <?php foreach (array_slice($ranked, 0, 10) as $entry): ?>
                            <li><span><b><?= $entry['rank'] ?></b> <?= e(decodeStored($entry['article']['site_name'])) ?></span><span class="<?= $entry['breakdown']['penalty'] < 0 ? 'minus' : '' ?>"><?= formatPoints($entry['score']) ?></span></li>
                        <?php endforeach; ?>
                        <?php if (empty($ranked)): ?><li class="muted">Noch keine Treffer.</li><?php endif; ?>
                    </ol>
                    <a href="<?= e(url($sessionId, 'ranking', ['q' => $query])) ?>" style="display:block;margin-top:10px">Ganze Rangliste ansehen →</a>
                </div>
            </aside>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'ads'): ?>
            <h1>Werbung</h1>
            <p class="lead">Die Kinder können für ihren Artikel Anzeigen schalten und zahlen pro Klick aus ihrem Werbebudget. Anzeigen sind als „Gesponsert“ gekennzeichnet und bringen keine Punkte.</p>
            <form method="post" action="<?= e(url($sessionId, 'admin/update')) ?>">
                <?= csrfField() ?>
                <input type="hidden" name="tab" value="ads">
                <div class="release">
                    <label class="check">
                        <input type="checkbox" name="ads_enabled" value="1" <?= $session['ads']['enabled'] ? 'checked' : '' ?> <?= $readonly ?>>
                        <span><b>Werbung einschalten</b><br><span class="muted">Dann erscheint bei den Kindern oben der Link „Werben“.</span></span>
                    </label>
                </div>
                <div class="settings-row">
                    <span>Werbebudget pro Kind</span>
                    <span class="inputs"><label><input type="text" name="budget" inputmode="decimal" value="<?= e(str_replace('.', ',', sprintf('%.2f', $session['ads']['budget'] / 100))) ?>" aria-label="Werbebudget pro Kind in Euro" <?= $readonly ?>> €</label></span>
                </div>
                <h2 class="rule-group">Übliche Preise pro Klick <small>– wähle, was zu eurem Thema passt</small></h2>
                <div class="presets">
                    <?php foreach (AD_PRICE_PRESETS as $key => $preset): ?>
                        <label class="preset">
                            <input type="radio" name="price_preset" value="<?= e($key) ?>" <?= $session['ads']['price_preset'] === $key ? 'checked' : '' ?> <?= $readonly ?>>
                            <span><b><?= e($preset['label']) ?></b><small><?= e($preset['example']) ?><br>
                                <?= $key === 'competitive' ? 'ab ' . formatEuro($preset['min']) : formatEuro($preset['min']) . ' – ' . formatEuro($preset['max']) ?> pro Klick</small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="muted small">Richtwerte, angelehnt an echte Suchmaschinen-Werbung in Deutschland. Die Kinder sehen sie auf ihrer Werbeseite.</p>
                <div class="save-bar"><button class="btn btn-primary" type="submit" <?= $readonly ?>>Speichern</button></div>
            </form>

            <h2 class="rule-group">Gebuchte Anzeigen</h2>
            <?php if (empty($allAds)): ?>
                <p class="muted">Noch keine Anzeigen.</p>
            <?php else: ?>
            <table class="list">
                <thead><tr><th>Website</th><th>Suchwörter</th><th>Gebot</th><th>Gezeigt</th><th>Klicks</th><th>Ausgegeben</th></tr></thead>
                <tbody>
                <?php foreach ($allAds as $articleId => $ad): if (!isset($articles[$articleId])) continue; ?>
                    <tr>
                        <td><?= e(decodeStored($articles[$articleId]['site_name'])) ?><?= empty($ad['active']) ? ' <span class="muted small">(aus)</span>' : '' ?></td>
                        <td><?= e(implode(', ', $ad['terms'] ?? [])) ?></td>
                        <td><?= formatEuro($ad['bid'] ?? 0) ?></td>
                        <td><?= (int) ($ad['impressions'] ?? 0) ?></td>
                        <td><?= (int) ($ad['clicks'] ?? 0) ?></td>
                        <td><?= formatEuro($ad['spent'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
            <form method="post" action="<?= e(url($sessionId, 'admin/reset-ads')) ?>" style="margin-top:16px" onsubmit="return confirm('Budgets und Statistik aller Kinder zurücksetzen?')">
                <?= csrfField() ?>
                <button class="btn" type="submit" <?= $readonly ?>>Budget aller Kinder zurücksetzen</button>
            </form>
        <?php endif; ?>

        <?php if ($tab === 'overview'): ?>
            <h1>Übersicht über den Ergebnissen</h1>
            <p class="lead">Der <b>Satz-Sammler</b> ist immer an. Er ist kostenlos und schickt keine Daten weg: Aus den <?= OVERVIEW_SOURCES ?> besten Treffern nimmt er jeweils den Satz mit den meisten Suchwörtern.</p>
            <div class="box">
                <h2>Echte KI</h2>
                <?php if (aiConfigured()): ?>
                    <form method="post" action="<?= e(url($sessionId, 'admin/update')) ?>" style="margin-bottom:24px">
                        <?= csrfField() ?>
                        <input type="hidden" name="tab" value="overview">
                        <?php if (aiEnabled($session)): ?>
                            <p><b>Eingeschaltet</b> (Modell: <b><?= e(AI_MODEL) ?></b> über <?= e(aiProviderName()) ?>). Heute noch <b><?= aiRemainingToday($session) ?> von <?= aiDailyLimit() ?></b> KI-Übersichten.</p>
                            <p>So geht’s: Such mit der Klasse etwas, klick über den Ergebnissen auf „Wie ist das entstanden?“ und dann auf „Sprachmodell“. Dort kannst nur du eine KI-Übersicht erzeugen. Sie wird gespeichert und allen gezeigt.</p>
                            <p>
                                <a class="btn" href="<?= e(url($sessionId, 'overview', ['q' => $session['default_query'], 'tab' => 'ai'])) ?>">Für die Standardsuche öffnen</a>
                                <button class="btn" type="submit" name="ai_enabled" value="0" <?= $readonly ?>>KI ausschalten</button>
                            </p>
                        <?php else: ?>
                            <p>Auf diesem Server ist eine KI eingerichtet (Modell: <b><?= e(AI_MODEL) ?></b>). Für diese Klasse ist sie <b>ausgeschaltet</b>.</p>
                            <div class="alert alert-info">
                                <b>Datenschutz:</b> Wenn du eine KI-Übersicht erzeugst, schickt Suchly die Suchanfrage und Überschrift und Text der <?= OVERVIEW_SOURCES ?> bestplatzierten Artikel an <b><?= e(aiProviderName()) ?></b>.
                                <?= e(aiProviderName()) ?> gibt die Anfrage an den Anbieter des Modells weiter.
                                Kläre mit deiner Schule, ob ihr diesen Anbieter nutzen dürft.
                            </div>
                            <input type="hidden" name="ai_enabled" value="1">
                            <label class="check" style="margin:12px 0">
                                <input type="checkbox" name="privacy_confirmed" value="1" required <?= $readonly ?>>
                                <span>Ich habe den Hinweis gelesen. Die Texte der Kinder dürfen an <?= e(aiProviderName()) ?> geschickt werden.</span>
                            </label>
                            <button class="btn btn-primary" type="submit" <?= $readonly ?>>KI für diese Klasse einschalten</button>
                        <?php endif; ?>
                    </form>
                <?php else: ?>
                    <p>Noch nicht eingerichtet. Adresse, Schlüssel und Modell eines OpenAI-kompatiblen Anbieters gehören in die Datei <code>config.php</code> (<code>AI_BASE_URL</code>, <code>AI_API_KEY</code>, <code>AI_MODEL</code>). Ohne KI zeigt Suchly die Übersicht vom Satz-Sammler.</p>
                <?php endif; ?>
                <?php if (!empty($session['ai']['summaries'])): ?>
                    <h2 class="rule-group">Gespeicherte KI-Übersichten</h2>
                    <ul>
                        <?php foreach ($session['ai']['summaries'] as $summary): ?>
                            <li><a href="<?= e(url($sessionId, 'overview', ['q' => $summary['query'], 'tab' => 'ai'])) ?>"><?= e($summary['query']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($tab === 'articles'): ?>
            <h1>Artikel (<?= count($articles) ?>)</h1>
            <p class="lead">Du kannst jeden Artikel bearbeiten oder löschen.</p>
            <?php if (empty($articles)): ?>
                <p class="muted">Noch keine Artikel. Gib der Klasse den Code <b><?= e($sessionId) ?></b>.</p>
            <?php else: ?>
            <table class="list">
                <thead><tr><th>Website</th><th>Überschrift</th><th>von</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><span style="display:flex;gap:8px;align-items:center"><?= siteIcon($article) ?><?= e(decodeStored($article['site_name'])) ?></span></td>
                        <td><a href="<?= e(articleUrl($sessionId, $article)) ?>"><?= e(decodeStored($article['title'])) ?></a></td>
                        <td><?= e(decodeStored($article['author'])) ?></td>
                        <td class="actions">
                            <?php if (!$isDemo): ?>
                                <a class="btn btn-small" href="<?= e(articleUrl($sessionId, $article, 'edit')) ?>">Bearbeiten</a>
                                <form method="post" action="<?= e(url($sessionId, 'delete/' . $article['id'])) ?>" onsubmit="return confirm('Artikel wirklich löschen?')">
                                    <?= csrfField() ?>
                                    <button class="btn btn-small btn-danger" type="submit">Löschen</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        <?php endif; ?>
    </main>
</div>
<?php require VIEWS . '/partials/footer.php'; ?>
</div>
</body>
</html>
