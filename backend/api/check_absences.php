<?php
// ============================================
// BusTrack – Absence Checker (Cron Job)
// File: backend/api/check_absences.php
//
// PURPOSE: Run this via cron at end of evening
// Checks who missed the bus and alerts parents
//
// CRON EXAMPLE (run at 5:30 PM daily):
//   30 17 * * * php /var/www/html/bus-attendance/backend/api/check_absences.php
// ============================================

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/attendance.php'; // reuse sendSMS()

$db = getDB();
$date = date('Y-m-d');
$log = [];

// ============================================
// CASE 1: Morning absent (never boarded morning bus)
// ============================================
$stmt = $db->prepare("
    SELECT s.student_id, s.name, s.parent_phone, s.route
    FROM students s
    LEFT JOIN attendance a ON s.student_id = a.student_id AND a.date = ?
    WHERE s.active = 1 AND (a.id IS NULL OR a.morning = 0)
");
$stmt->execute([$date]);
$morningAbsent = $stmt->fetchAll();

foreach ($morningAbsent as $row) {
    $msg = "ALERT: {$row['name']} did NOT board the morning school bus today ({$date}). Please contact the school. - BusTrack";
    $result = sendSMS($row['parent_phone'], $msg, 'morning_absent', $row['student_id'], $db);
    $log[] = "[MORNING ABSENT] {$row['name']} ({$row['student_id']}) - SMS: " . ($result['sent'] ? 'sent' : 'failed');
}

// ============================================
// CASE 2: Boarded morning but NOT evening (most critical)
// Evening bus started but student hasn't scanned
// ============================================
$stmt = $db->prepare("
    SELECT s.student_id, s.name, s.parent_phone, a.morning_time
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    WHERE a.date = ? AND a.morning = 1 AND a.evening = 0
");
$stmt->execute([$date]);
$eveningMissed = $stmt->fetchAll();

foreach ($eveningMissed as $row) {
    $msg = "URGENT: {$row['name']} boarded the morning bus but has NOT boarded the evening bus yet. Please verify their whereabouts. - BusTrack";
    $result = sendSMS($row['parent_phone'], $msg, 'evening_absent', $row['student_id'], $db);
    $log[] = "[EVENING MISSING] {$row['name']} ({$row['student_id']}) - SMS: " . ($result['sent'] ? 'sent' : 'failed');
}

// ============================================
// CASE 3: Full absence (neither morning nor evening)
// ============================================
$stmt = $db->prepare("
    SELECT s.student_id, s.name, s.parent_phone
    FROM attendance a
    JOIN students s ON a.student_id = s.student_id
    WHERE a.date = ? AND a.morning = 0 AND a.evening = 0
");
$stmt->execute([$date]);
$fullAbsent = $stmt->fetchAll();

foreach ($fullAbsent as $row) {
    $msg = "INFO: {$row['name']} was fully absent from school bus today ({$date}). - BusTrack";
    $result = sendSMS($row['parent_phone'], $msg, 'full_absent', $row['student_id'], $db);
    $log[] = "[FULL ABSENT] {$row['name']} ({$row['student_id']}) - SMS: " . ($result['sent'] ? 'sent' : 'failed');
}

// Output log
$summary = [
    'date'            => $date,
    'morning_absent'  => count($morningAbsent),
    'evening_missing' => count($eveningMissed),
    'full_absent'     => count($fullAbsent),
    'log'             => $log,
];

// If run from CLI
if (php_sapi_name() === 'cli') {
    echo "=== BusTrack Absence Check: {$date} ===\n";
    echo "Morning absent: " . count($morningAbsent) . "\n";
    echo "Evening missing: " . count($eveningMissed) . "\n";
    echo "Full absent: " . count($fullAbsent) . "\n";
    echo implode("\n", $log) . "\n";
} else {
    echo json_encode($summary);
}
