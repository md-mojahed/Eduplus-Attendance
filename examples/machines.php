<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eduplus\EduplusAttendance;

$apiKey = 'your-api-key-here';

// --- List all machines ---
$machines = EduplusAttendance::setApiKey($apiKey)->machines();

echo "Machines: " . count($machines) . "\n";
foreach ($machines as $m) {
    $tags = implode(', ', $m['tags'] ?? []);
    echo "  [{$m['identifier']}] {$m['label']} — {$m['vendor']} — {$m['sync_status']}";
    if ($tags) echo " — Tags: {$tags}";
    echo "\n";
}
