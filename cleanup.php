<?php
/**
 * Cleanup-Script für alte Sessions
 * Kann als Cronjob täglich ausgeführt werden
 * 
 * Beispiel Crontab:
 * 0 2 * * * php /pfad/zum/search/cleanup.php
 */

require_once __DIR__ . '/src/session.php';

echo "Starting cleanup...\n";
cleanupOldSessions();
echo "Cleanup completed.\n";
