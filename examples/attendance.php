<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Eduplus\EduplusAttendance;

$apiKey = 'your-api-key-here';

// --- Get today's attendance ---
$records = EduplusAttendance::setApiKey($apiKey)
    ->attendance([
        'start' => date('Y-m-d'),
        'end' => date('Y-m-d'),
    ]);

echo "Today's attendance: " . count($records) . " records\n";
foreach ($records as $r) {
    echo "  {$r['person_identifier']} — {$r['first_checkin']} to {$r['last_checkout']} — {$r['total_minutes_inside']} min inside\n";
}

// --- Get attendance for a specific date with late/absent rules ---
$records = EduplusAttendance::setApiKey($apiKey)
    ->attendanceForDate('2026-04-30', [
        'late_time' => '09:30',
        'absent_time' => '10:00',
        'rules' => [
            'REG001' => ['late_time' => '09:00', 'absent_time' => '09:15'],
            'REG002' => ['late_time' => '10:00'],
        ],
    ]);

echo "\nAttendance with rules:\n";
foreach ($records as $r) {
    echo "  {$r['person_identifier']} — Status: {$r['status']} — Checkin: {$r['first_checkin']}\n";
}

// --- Filter by machine ---
$records = EduplusAttendance::setApiKey($apiKey)
    ->attendance([
        'start' => '2026-04-01',
        'end' => '2026-04-30',
        'machine' => '5th_floor',
    ]);

echo "\n5th floor attendance: " . count($records) . " records\n";

// --- Filter by tags ---
$records = EduplusAttendance::setApiKey($apiKey)
    ->attendance([
        'start' => date('Y-m-d'),
        'end' => date('Y-m-d'),
        'tags' => 'students',
    ]);

echo "Student machines attendance: " . count($records) . " records\n";
