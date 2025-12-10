<?php
if (!isAdmin($sessionId)) {
    $_SESSION['error'] = 'Zugriff verweigert';
    header("Location: ?session=$sessionId");
    exit;
}

$rules = $session['scoring_rules'];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ranking-Einstellungen - Suchly</title>
    <link rel="stylesheet" href="/style.css">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Favicon from https://favicon.io/emoji-favicons/magnifying-glass-tilted-left -->
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="manifest" href="/site.webmanifest">
</head>
<body>

<div class="container">
    
    <div class="article-header">
        <a href="<?= url($sessionId) ?>" class="back-link">← Zurück zur Suche</a>
    </div>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?= e($_SESSION['success']) ?>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <div class="card">
        <h1>Ranking-Einstellungen</h1>
        <p class="subtitle">Konfiguriere, wie Artikel bewertet werden sollen.</p>

        <form method="POST" action="<?= url($sessionId, 'admin/update') ?>">
            <table class="settings-table">
                <thead>
                    <tr>
                        <th>Regel</th>
                        <th>Punkte</th>
                        <th>Aktiv</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <strong>Suchwort in Überschrift</strong>
                            <small>Wird einmalig vergeben, wenn der Suchbegriff im Titel vorkommt</small>
                        </td>
                        <td>
                            <input type="number" name="rules[title_match][points]" 
                                   value="<?= $rules['title_match']['points'] ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[title_match][enabled]" 
                                   <?= $rules['title_match']['enabled'] ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Suchwort im Text</strong>
                            <small>Pro Vorkommen des Suchbegriffs im Artikel-Text</small>
                        </td>
                        <td>
                            <input type="number" name="rules[keyword_in_text][points]" 
                                   value="<?= $rules['keyword_in_text']['points'] ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[keyword_in_text][enabled]" 
                                   <?= $rules['keyword_in_text']['enabled'] ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Bild vorhanden</strong>
                            <small>Wird einmalig vergeben, wenn ein Bild eingebunden ist</small>
                        </td>
                        <td>
                            <input type="number" name="rules[has_image][points]" 
                                   value="<?= $rules['has_image']['points'] ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[has_image][enabled]" 
                                   <?= $rules['has_image']['enabled'] ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Ausgehende Verweise</strong>
                            <small>Pro Link zu einem anderen Artikel</small>
                        </td>
                        <td>
                            <input type="number" name="rules[outgoing_links][points]" 
                                   value="<?= $rules['outgoing_links']['points'] ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[outgoing_links][enabled]" 
                                   <?= $rules['outgoing_links']['enabled'] ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Eingehende Verweise</strong>
                            <small>Pro Link von einem anderen Artikel zu diesem Artikel</small>
                        </td>
                        <td>
                            <input type="number" name="rules[incoming_links][points]" 
                                   value="<?= $rules['incoming_links']['points'] ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[incoming_links][enabled]" 
                                   <?= $rules['incoming_links']['enabled'] ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Gewichtete Verweise</strong>
                            <small>Zweite Runde: Jeder eingehende Link gibt Punkte basierend auf dem Score des verlinkenden Artikels. Faktor in % (z.B. 10 = 10% vom Score).</small>
                        </td>
                        <td>
                            <input type="number" name="rules[weighted_incoming_links][points]" 
                                   value="<?= $rules['weighted_incoming_links']['points'] ?? 10 ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[weighted_incoming_links][enabled]" 
                                   <?= ($rules['weighted_incoming_links']['enabled'] ?? false) ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Keyword-Dichte</strong>
                            <small>Suchwort / Gesamtwörter × Faktor. Beispiel: 5% Dichte × 50 Punkte = 2,5 Pkt.</small>
                        </td>
                        <td>
                            <input type="number" name="rules[keyword_density][points]" 
                                   value="<?= $rules['keyword_density']['points'] ?? 50 ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[keyword_density][enabled]" 
                                   <?= ($rules['keyword_density']['enabled'] ?? false) ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Optimale Textlänge</strong>
                            <small>Ziel-Wortanzahl: <input type="number" name="rules[optimal_length][target]" 
                                   value="<?= $rules['optimal_length']['target'] ?? 500 ?>" 
                                   min="50" step="50" style="width: 80px; display: inline-block;"> Wörter. 
                                   Pro Wort Abweichung: -0,1 Pkt.</small>
                        </td>
                        <td>
                            <input type="number" name="rules[optimal_length][points]" 
                                   value="<?= $rules['optimal_length']['points'] ?? 10 ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[optimal_length][enabled]" 
                                   <?= ($rules['optimal_length']['enabled'] ?? false) ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    
                    <tr>
                        <td>
                            <strong>Suchwort-Spam-Strafe</strong>
                            <small>Bestraft wiederholtes Aneinanderreihen des Suchbegriffs (z.B. "Drache Drache Drache"). Pro Vorkommnis.</small>
                        </td>
                        <td>
                            <input type="number" name="rules[keyword_stuffing_penalty][points]" 
                                   value="<?= $rules['keyword_stuffing_penalty']['points'] ?? 50 ?>" 
                                   min="0" step="1" class="points-input">
                        </td>
                        <td>
                            <input type="checkbox" name="rules[keyword_stuffing_penalty][enabled]" 
                                   <?= ($rules['keyword_stuffing_penalty']['enabled'] ?? true) ? 'checked' : '' ?>>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="info-box mt-4">
                <strong>💡 Tipp:</strong> Deaktiviere einzelne Regeln, um Schüler:innen zu zeigen, 
                wie sich das Ranking verändert. So können verschiedene Ranking-Algorithmen 
                spielerisch erprobt werden!
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-large">Einstellungen speichern</button>
            </div>
        </form>
    </div>

</div>

<?php include 'footer.php'; ?>
