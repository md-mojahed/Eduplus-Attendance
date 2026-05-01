<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eduplus\EduplusAttendance;

$apiKey = 'your-api-key-here';

// --- Get today's punches ---
$punches = EduplusAttendance::setApiKey($apiKey)
    ->punches([
        'start' => date('Y-m-d'),
        'end' => date('Y-m-d'),
    ]);

echo "Today's punches: " . count($punches) . "\n";
foreach ($punches as $p) {
    echo "  {$p['person_identifier']} — {$p['punched_at']} — {$p['punch_type']}\n";
}

// --- Get punches for a specific person ---
$punches = EduplusAttendance::setApiKey($apiKey)
    ->personPunches('REG001', [
        'start' => '2026-04-01',
        'end' => '2026-04-30',
    ]);

echo "\nREG001 punches: " . count($punches) . "\n";
foreach ($punches as $p) {
    echo "  {$p['punched_at']} — {$p['punch_type']} — Device: {$p['device_identifier']}\n";
}
