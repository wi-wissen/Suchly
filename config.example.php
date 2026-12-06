<?php

// Copy this file to config.php and fill in your values.

// FriendlyCaptcha (not used yet)
define('FRIENDLYCAPTCHA_SITEKEY', 'YOUR_SITEKEY');
define('FRIENDLYCAPTCHA_SECRET', 'YOUR_SECRET');

// Unsplash API for the title images (without a key the image search is hidden)
define('UNSPLASH_ACCESS_KEY', 'YOUR_ACCESS_KEY');

// Base path, empty for an installation in the web root (e.g. '/suchly' for a sub folder)
define('BASE_URL', '');

// Host name shown in addresses, e.g. 'suchly.wi7.net' (empty: the host of the request)
define('SITE_HOST', '');

// Optional: real AI for the overview above the results (any OpenAI-compatible API).
// Without these settings Suchly only uses the sentence collector ("Satz-Sammler").
// Even when set up, every teacher has to switch the AI on for the class after a privacy notice.
define('AI_BASE_URL', '');       // e.g. 'https://openrouter.ai/api/v1'
define('AI_API_KEY', '');
define('AI_MODEL', '');          // e.g. 'deepseek/deepseek-v4-flash' (tested: cheapest per summary)
define('AI_PROVIDER', '');       // name in the privacy notice, e.g. 'OpenRouter' (empty: host of AI_BASE_URL)
define('AI_REASONING_EFFORT', 'off'); // 'off' (OpenRouter), 'low' (OpenAI format) or '' to leave out
define('AI_DAILY_LIMIT', 5);     // AI summaries per class and day
