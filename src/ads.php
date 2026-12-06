<?php

/**
 * Ads ("Werbung"): every kid can book one ad for their own article.
 * Stored in data/<sessionId>/ads.json, keyed by article id. Money is in cents.
 *
 * Rules: highest bid wins, at most N ads per search, pay per click,
 * no budget left -> ad disappears, clicks on your own ad are free.
 * Ads have no influence on the ranking points.
 */

/**
 * Typical click prices (guide values) the teacher can choose for the class.
 */
const AD_PRICE_PRESETS = [
    'hobby' => ['label' => 'Hobby & Fantasy', 'example' => 'z. B. Drachen', 'min' => 10, 'max' => 50],
    'school' => ['label' => 'Schule & Bildung', 'example' => 'z. B. Nachhilfe', 'min' => 50, 'max' => 150],
    'tech' => ['label' => 'Auto & Technik', 'example' => 'z. B. E-Autos', 'min' => 150, 'max' => 300],
    'competitive' => ['label' => 'Sehr umkämpft', 'example' => 'z. B. Versicherungen', 'min' => 500, 'max' => 1000],
];

function adsFile($sessionId) {
    return sessionDir($sessionId) . '/ads.json';
}

function loadAds($sessionId) {
    $file = adsFile($sessionId);
    if (!file_exists($file)) {
        return [];
    }
    $ads = json_decode(file_get_contents($file), true);
    return is_array($ads) ? $ads : [];
}

function saveAds($sessionId, $ads) {
    file_put_contents(adsFile($sessionId), json_encode($ads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * Updates the stored ads under an exclusive lock (clicks can happen at the same time).
 */
function updateAds($sessionId, callable $change) {
    $handle = fopen(adsFile($sessionId), 'c+');
    flock($handle, LOCK_EX);
    $content = stream_get_contents($handle);
    $ads = json_decode($content ?: '[]', true) ?: [];

    $ads = $change($ads);

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, json_encode($ads, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $ads;
}

function emptyAd($articleId) {
    return ['article_id' => $articleId, 'terms' => [], 'bid' => 0, 'active' => false,
            'spent' => 0, 'impressions' => 0, 'clicks' => 0];
}

function getAd($sessionId, $articleId) {
    return array_merge(emptyAd($articleId), loadAds($sessionId)[$articleId] ?? []);
}

function remainingBudget($session, $ad) {
    return max(0, (int) $session['ads']['budget'] - (int) $ad['spent']);
}

/**
 * Saves the ad of one article. Terms are parsed like a search query.
 */
function saveAd($sessionId, $articleId, $termsInput, $bidInput, $active) {
    $terms = array_slice(parseQuery($termsInput), 0, 5);
    $bid = parseEuroToCents($bidInput);
    if ($bid === null || $bid < 1) {
        throw new Exception('Bitte gib ein Gebot pro Klick ein, z. B. 0,30.');
    }
    if ($bid > 2000) {
        throw new Exception('Das Gebot ist zu hoch (höchstens 20 € pro Klick).');
    }
    if (empty($terms)) {
        throw new Exception('Bitte gib mindestens ein Suchwort für deine Anzeige ein.');
    }

    updateAds($sessionId, function ($ads) use ($articleId, $terms, $bid, $active) {
        $ad = array_merge(emptyAd($articleId), $ads[$articleId] ?? []);
        $ad['terms'] = $terms;
        $ad['bid'] = $bid;
        $ad['active'] = (bool) $active;
        $ads[$articleId] = $ad;
        return $ads;
    });
}

function deleteAdsOfArticle($sessionId, $articleId) {
    if (!file_exists(adsFile($sessionId))) {
        return;
    }
    updateAds($sessionId, function ($ads) use ($articleId) {
        unset($ads[$articleId]);
        return $ads;
    });
}

/**
 * Teacher: sets "spent" back to 0 for all ads.
 */
function resetAdBudgets($sessionId) {
    if (!file_exists(adsFile($sessionId))) {
        return;
    }
    updateAds($sessionId, function ($ads) {
        foreach ($ads as $id => $ad) {
            $ads[$id]['spent'] = 0;
            $ads[$id]['clicks'] = 0;
            $ads[$id]['impressions'] = 0;
        }
        return $ads;
    });
}

/**
 * All active ads that bid on at least one of the terms and can still pay their bid.
 * Sorted by bid, highest first.
 */
function competingAds($session, $terms, $articles) {
    if (!$session['ads']['enabled'] || empty($terms)) {
        return [];
    }
    $candidates = [];
    foreach (loadAds($session['id']) as $articleId => $ad) {
        $ad = array_merge(emptyAd($articleId), $ad);
        if (!$ad['active'] || !isset($articles[$articleId])) {
            continue;
        }
        if (empty(array_intersect($ad['terms'], $terms))) {
            continue;
        }
        if (remainingBudget($session, $ad) < $ad['bid']) {
            continue;
        }
        $candidates[] = $ad;
    }
    usort($candidates, fn($a, $b) => $b['bid'] <=> $a['bid']);
    return $candidates;
}

/**
 * The ads shown above the results (highest bids win).
 */
function selectAds($session, $terms, $articles) {
    return array_slice(competingAds($session, $terms, $articles), 0, (int) $session['ads']['max_per_search']);
}

/**
 * Counts that the ads were shown (not in the demo and not for the kid's own ad).
 */
function recordImpressions($session, $ads, $ownArticleId) {
    $ids = array_values(array_filter(array_column($ads, 'article_id'), fn($id) => $id !== $ownArticleId));
    if (empty($ids) || isReadOnlySession($session['id'])) {
        return;
    }
    updateAds($session['id'], function ($stored) use ($ids) {
        foreach ($ids as $id) {
            if (isset($stored[$id])) {
                $stored[$id]['impressions'] = ($stored[$id]['impressions'] ?? 0) + 1;
            }
        }
        return $stored;
    });
}

/**
 * Charges one click. Own clicks and clicks in the demo are free.
 */
function recordClick($session, $articleId, $ownArticleId) {
    if ($articleId === $ownArticleId || isReadOnlySession($session['id']) || !file_exists(adsFile($session['id']))) {
        return;
    }
    $budget = (int) $session['ads']['budget'];
    updateAds($session['id'], function ($stored) use ($articleId, $budget) {
        if (!isset($stored[$articleId])) {
            return $stored;
        }
        $ad = array_merge(emptyAd($articleId), $stored[$articleId]);
        if ($budget - $ad['spent'] >= $ad['bid']) {
            $ad['spent'] += $ad['bid'];
            $ad['clicks']++;
        }
        $stored[$articleId] = $ad;
        return $stored;
    });
}

/**
 * Highest bid of the other kids per term (shown on the ad page).
 */
function highestBidsByTerm($sessionId, $ownArticleId) {
    $bids = [];
    foreach (loadAds($sessionId) as $articleId => $ad) {
        if ($articleId === $ownArticleId || empty($ad['active'])) {
            continue;
        }
        foreach ($ad['terms'] ?? [] as $term) {
            $bids[$term] = max($bids[$term] ?? 0, (int) $ad['bid']);
        }
    }
    arsort($bids);
    return $bids;
}
