<?php

/**
 * Berechnet Score für einen Artikel
 * Wird bei jeder Suche live berechnet (14-28 Artikel = kein Problem)
 */
function calculateScore($article, $searchTerm, $rules, $allArticles, $articleScores = null) {
    $score = 0;
    $breakdown = [];
    
    // title_match (boolean)
    if ($rules['title_match']['enabled']) {
        $hasMatch = stripos($article['title'], $searchTerm) !== false;
        $points = $hasMatch ? $rules['title_match']['points'] : 0;
        $breakdown['title_match'] = [
            'label' => 'Suchwort in Überschrift',
            'active' => $hasMatch,
            'points' => $points
        ];
        $score += $points;
    }
    
    // keyword_in_text (per_occurrence)
    if ($rules['keyword_in_text']['enabled']) {
        $count = substr_count(strtolower($article['body']), strtolower($searchTerm));
        $points = $count * $rules['keyword_in_text']['points'];
        $breakdown['keyword_in_text'] = [
            'label' => 'Suchwörter im Text',
            'count' => $count,
            'points_per' => $rules['keyword_in_text']['points'],
            'points' => $points
        ];
        $score += $points;
    }
    
    // Suchwort-Spam-Strafe
    if (isset($rules['keyword_stuffing_penalty']) && $rules['keyword_stuffing_penalty']['enabled']) {
        $penalty = detectKeywordStuffing($article['body'], $searchTerm, $rules['keyword_stuffing_penalty']);
        $breakdown['keyword_stuffing_penalty'] = [
            'label' => 'Suchwort-Spam-Strafe',
            'active' => $penalty > 0,
            'points' => -$penalty
        ];
        $score -= $penalty;
    }
    
    // has_image (boolean)
    if ($rules['has_image']['enabled']) {
        $hasImage = !empty($article['image_url']);
        $points = $hasImage ? $rules['has_image']['points'] : 0;
        $breakdown['has_image'] = [
            'label' => 'Bild vorhanden',
            'active' => $hasImage,
            'points' => $points
        ];
        $score += $points;
    }
    
    // Keyword-Dichte berechnen
    if ($rules['keyword_density']['enabled']) {
        $words = str_word_count(mb_strtolower($article['body']), 1);
        $totalWords = count($words);
        $keywordCount = 0;
        
        foreach ($words as $word) {
            if (mb_stripos($word, mb_strtolower($searchTerm)) !== false) {
                $keywordCount++;
            }
        }
        
        $density = $totalWords > 0 ? ($keywordCount / $totalWords) : 0;
        $densityPoints = round($density * $rules['keyword_density']['points'], 2);
        $score += $densityPoints;
        
        $breakdown['keyword_density'] = [
            'label' => 'Keyword-Dichte',
            'points' => $densityPoints,
            'active' => true,
            'density' => round($density * 100, 2) // in Prozent für Anzeige
        ];
    }
    
    // Optimale Textlänge
    if ($rules['optimal_length']['enabled']) {
        $words = str_word_count($article['body']);
        $targetLength = $rules['optimal_length']['target'] ?? 500;
        $deviation = abs($words - $targetLength);
        
        // Penalty: 0.1 Punkte pro Wort Abweichung
        $penalty = $deviation * 0.1;
        
        // Maximalpunkte minus Penalty, aber nie unter 0
        $maxPoints = $rules['optimal_length']['points'];
        $lengthPoints = max(0, $maxPoints - $penalty);
        
        $score += $lengthPoints;
        
        $breakdown['optimal_length'] = [
            'label' => 'Optimale Textlänge',
            'points' => round($lengthPoints, 2),
            'active' => true,
            'current' => $words,
            'target' => $targetLength,
            'deviation' => $deviation
        ];
    }
    
    // outgoing_links (per_count)
    if ($rules['outgoing_links']['enabled']) {
        $count = count($article['outgoing_links'] ?? []);
        $points = $count * $rules['outgoing_links']['points'];
        $breakdown['outgoing_links'] = [
            'label' => 'Ausgehende Verweise',
            'count' => $count,
            'points_per' => $rules['outgoing_links']['points'],
            'points' => $points
        ];
        $score += $points;
    }
    
    // incoming_links (per_count)
    if ($rules['incoming_links']['enabled']) {
        $count = countIncomingLinks($article['id'], $allArticles);
        $points = $count * $rules['incoming_links']['points'];
        $breakdown['incoming_links'] = [
            'label' => 'Eingehende Verweise',
            'count' => $count,
            'points_per' => $rules['incoming_links']['points'],
            'points' => $points
        ];
        $score += $points;
    }
    
    // weighted_incoming_links (PageRank-ähnlich)
    if ($rules['weighted_incoming_links']['enabled'] && $articleScores !== null) {
        $weightedPoints = calculateWeightedIncomingLinks($article['id'], $allArticles, $articleScores, $rules['weighted_incoming_links']['points']);
        $breakdown['weighted_incoming_links'] = [
            'label' => 'Gewichtete eingehende Verweise',
            'points' => $weightedPoints,
            'active' => $weightedPoints > 0
        ];
        $score += $weightedPoints;
    }
    
    return [
        'score' => round($score, 2),
        'breakdown' => $breakdown
    ];
}

/**
 * Berechnet gewichtete eingehende Links (vereinfachter PageRank)
 * Jeder Link gibt Punkte basierend auf dem Score des verlinkenden Artikels
 */
function calculateWeightedIncomingLinks($articleId, $allArticles, $articleScores, $factor) {
    $totalWeight = 0;
    
    foreach ($allArticles as $article) {
        // Prüfen ob dieser Artikel auf unseren Artikel verlinkt
        if (in_array($articleId, $article['outgoing_links'] ?? [])) {
            // Score des verlinkenden Artikels holen
            $linkingScore = $articleScores[$article['id']] ?? 0;
            
            // Gewicht: Score des verlinkenden Artikels * Faktor
            $totalWeight += $linkingScore * ($factor / 100);
        }
    }
    
    return round($totalWeight, 2);
}

/**
 * Zählt eingehende Links für einen Artikel
 */
function countIncomingLinks($articleId, $allArticles) {
    $count = 0;
    
    foreach ($allArticles as $article) {
        if (in_array($articleId, $article['outgoing_links'] ?? [])) {
            $count++;
        }
    }
    
    return $count;
}

/**
 * Rankt alle Artikel nach Score
 */
function rankArticles($sessionId) {
    $session = loadSession($sessionId);
    $articles = loadArticles($sessionId);
    
    // Erste Runde: Basis-Scoring ohne gewichtete Links
    $firstRoundScores = [];
    foreach ($articles as $article) {
        $scoring = calculateScore(
            $article, 
            $session['search_term'], 
            $session['scoring_rules'], 
            $articles,
            null // Keine Scores für erste Runde
        );
        
        $firstRoundScores[$article['id']] = $scoring['score'];
    }
    
    // Zweite Runde: Mit gewichteten Links
    $ranked = [];
    foreach ($articles as $article) {
        $scoring = calculateScore(
            $article, 
            $session['search_term'], 
            $session['scoring_rules'], 
            $articles,
            $firstRoundScores // Scores aus erster Runde übergeben
        );
        
        $ranked[] = [
            'article' => $article,
            'score' => $scoring['score'],
            'breakdown' => $scoring['breakdown']
        ];
    }
    
    // Nach Score sortieren (höchster zuerst)
    usort($ranked, fn($a, $b) => $b['score'] <=> $a['score']);
    
    return $ranked;
}

/**
 * Erkennt Keyword-Stuffing (wiederholtes Aneinanderreihen)
 * Bestraft Muster wie "Drache Drache Drache" oder "DracheDracheDrache"
 */
function detectKeywordStuffing($text, $keyword, $rule) {
    $penalty = 0;
    $text = strtolower($text);
    $keyword = strtolower($keyword);
    
    // Pattern: Keyword direkt hintereinander (mit nicht-alphabetischen Zeichen dazwischen)
    // z.B. "Drache Drache" oder "DracheDrache"
    $pattern = '/(' . preg_quote($keyword, '/') . '[a-zA-Z]*[^a-zA-Z]*){2,}/i';
    
    if (preg_match_all($pattern, $text, $matches)) {
        foreach ($matches[0] as $match) {
            // Zähle wie oft das Keyword in dieser Gruppe vorkommt
            $repetitions = substr_count(strtolower($match), $keyword);
            
            // Bestrafe ab 2 Wiederholungen
            if ($repetitions >= 2) {
                // Jede Wiederholung ab der 2. wird bestraft
                $penalty += ($repetitions - 1) * ($rule['points'] ?? 50);
            }
        }
    }
    
    return $penalty;
}
