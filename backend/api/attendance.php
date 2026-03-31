<?php
// ============================================
// BusTrack – Attendance API
// File: backend/api/attendance.php
// Endpoint: POST /backend/api/attendance.php
// ============================================

require_once __DIR__ . '/../config/db.php';

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    exit(0);
}

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// ---- GET: Fetch attendance records ----
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $db = getDB();
    $studentId = $_GET['student_id'] ?? null;
    $date      = $_GET['date']       ?? date('Y-m-d');
    $month     = $_GET['month']      ?? null;
    $route     = $_GET['route']      ?? null;
    $busNumber = $_GET['bus_number'] ?? null;
    $status    = $_GET['status']     ?? null;

    if ($studentId) {
        if ($month) {
            // Monthly attendance
            $stmt = $db->prepare("
                SELECT a.*, s.name, s.route, b.bus_number, b.start_point, b.end_point
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                LEFT JOIN bus_routes b ON s.route = b.route_name
                WHERE a.student_id = ? AND DATE_FORMAT(a.date,'%Y-%m') = ?
                ORDER BY a.date DESC
            ");
            $stmt->execute([$studentId, $month]);
        } else {
            // Single date
            $stmt = $db->prepare("
                SELECT a.*, s.name, s.route, b.bus_number, b.start_point, b.end_point
                FROM attendance a
                JOIN students s ON a.student_id = s.student_id
                LEFT JOIN bus_routes b ON s.route = b.route_name
                WHERE a.student_id = ? AND a.date = ?
            ");
            $stmt->execute([$studentId, $date]);
        }
        jsonResponse(true, 'Records fetched', ['data' => $stmt->fetchAll()]);
    } else {
        // All students for a date (admin use)
        $sql = "
            SELECT s.student_id, s.name, s.class, s.route, s.parent_phone,
                   b.bus_number, b.start_point, b.end_point, b.total_seats,
                   COALESCE(a.morning,0) as morning,
                   a.morning_time,
                   COALESCE(a.evening,0) as evening,
                   a.evening_time
            FROM students s
            LEFT JOIN attendance a ON s.student_id = a.student_id AND a.date = ?
            LEFT JOIN bus_routes b ON s.route = b.route_name
            WHERE s.active = 1
        ";
        $params = [$date];

        if ($route) {
            $sql .= " AND s.route = ?";
            $params[] = $route;
        }
        if ($busNumber) {
            $sql .= " AND b.bus_number = ?";
            $params[] = $busNumber;
        }
        if ($status === 'present') {
            $sql .= " AND COALESCE(a.morning,0) = 1 AND COALESCE(a.evening,0) = 1";
        } elseif ($status === 'partial') {
            $sql .= " AND ((COALESCE(a.morning,0) = 1 AND COALESCE(a.evening,0) = 0) OR (COALESCE(a.morning,0) = 0 AND COALESCE(a.evening,0) = 1))";
        } elseif ($status === 'absent') {
            $sql .= " AND COALESCE(a.morning,0) = 0 AND COALESCE(a.evening,0) = 0";
        }

        $sql .= " ORDER BY b.bus_number, s.name";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $busSummary = [];
        foreach ($rows as $row) {
            $key = $row['bus_number'] ?: $row['route'] ?: 'Unassigned';
            if (!isset($busSummary[$key])) {
                $busSummary[$key] = [
                    'route' => $row['route'],
                    'bus_number' => $row['bus_number'],
                    'start_point' => $row['start_point'],
                    'end_point' => $row['end_point'],
                    'total_seats' => (int) ($row['total_seats'] ?? 0),
                    'students_assigned' => 0,
                    'morning_boarded' => 0,
                    'evening_boarded' => 0,
                ];
            }
            $busSummary[$key]['students_assigned']++;
            $busSummary[$key]['morning_boarded'] += (int) $row['morning'];
            $busSummary[$key]['evening_boarded'] += (int) $row['evening'];
        }

        foreach ($busSummary as &$summary) {
            $occupied = max($summary['morning_boarded'], $summary['evening_boarded']);
            $summary['available_seats'] = max($summary['total_seats'] - $occupied, 0);
        }

        jsonResponse(true, 'Daily records fetched', [
            'date' => $date,
            'filters' => ['route' => $route, 'bus_number' => $busNumber, 'status' => $status],
            'data' => $rows,
            'bus_summary' => array_values($busSummary),
        ]);
    }
}

// ---- POST: Mark attendance ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get input (supports both form-data and JSON)
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $student_id = trim($_POST['student_id'] ?? $input['student_id'] ?? '');
    $type       = trim($_POST['type']       ?? $input['type']       ?? ''); // 'morning' or 'evening'
    $pid_data   = trim($_POST['pid_data']   ?? $input['pid_data']   ?? ''); // Fingerprint data (optional)

    // Validate
    if (empty($student_id)) {
        jsonResponse(false, 'student_id is required');
    }
    if (!in_array($type, ['morning', 'evening'])) {
        jsonResponse(false, 'type must be "morning" or "evening"');
    }

    $db   = getDB();
    $date = date('Y-m-d');
    $time = date('H:i:s');

    // Verify student exists
    $stmt = $db->prepare("
        SELECT s.*, b.bus_number, b.start_point, b.end_point, b.total_seats
        FROM students s
        LEFT JOIN bus_routes b ON s.route = b.route_name
        WHERE s.student_id = ? AND s.active = 1
    ");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch();
    if (!$student) {
        jsonResponse(false, 'Student not found or inactive');
    }

    // Check if already marked
    $stmt = $db->prepare("SELECT * FROM attendance WHERE student_id = ? AND date = ?");
    $stmt->execute([$student_id, $date]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Check if already marked for this type
        if ($existing[$type] == 1) {
            jsonResponse(false, ucfirst($type) . ' attendance already marked today', [
                'already_marked' => true,
                'time' => $existing[$type . '_time']
            ]);
        }
        // Update existing record
        $col_time = $type . '_time';
        $stmt = $db->prepare("
            UPDATE attendance 
            SET {$type} = 1, {$col_time} = ?
            WHERE student_id = ? AND date = ?
        ");
        $stmt->execute([$time, $student_id, $date]);
    } else {
        // Insert new record
        if ($type === 'morning') {
            $stmt = $db->prepare("
                INSERT INTO attendance (student_id, date, morning, morning_time)
                VALUES (?, ?, 1, ?)
            ");
            $stmt->execute([$student_id, $date, $time]);
        } else {
            $stmt = $db->prepare("
                INSERT INTO attendance (student_id, date, evening, evening_time)
                VALUES (?, ?, 1, ?)
            ");
            $stmt->execute([$student_id, $date, $time]);
        }
    }

    // Fetch updated record
    $stmt = $db->prepare("SELECT * FROM attendance WHERE student_id = ? AND date = ?");
    $stmt->execute([$student_id, $date]);
    $record = $stmt->fetch();

    // --- Check attendance logic & send SMS ---
    $smsResult = triggerSMSIfNeeded($student, $record, $type, $db);
    $seatQuery = $db->prepare("
        SELECT COUNT(*)
        FROM attendance a
        JOIN students s ON a.student_id = s.student_id
        WHERE a.date = ? AND s.route = ? AND a.{$type} = 1
    ");
    $seatQuery->execute([$date, $student['route']]);
    $occupiedSeats = (int) $seatQuery->fetchColumn();
    $availableSeats = max(((int) ($student['total_seats'] ?? 0)) - $occupiedSeats, 0);

    jsonResponse(true, ucfirst($type) . ' attendance marked successfully', [
        'student_name' => $student['name'],
        'student_id'   => $student_id,
        'type'         => $type,
        'time'         => $time,
        'date'         => $date,
        'route'        => $student['route'],
        'bus_number'   => $student['bus_number'],
        'start_point'  => $student['start_point'],
        'end_point'    => $student['end_point'],
        'available_seats' => $availableSeats,
        'sms_sent'     => $smsResult['sent'],
        'sms_message'  => $smsResult['message'] ?? '',
        'parent_message_preview' => $smsResult['preview'] ?? '',
    ]);
}

// ============================================
// SMS Trigger Logic
// IF morning = YES AND evening = NO → alert
// IF both NO → full absence alert
// ============================================
function triggerSMSIfNeeded(array $student, array $record, string $type, PDO $db): array {
    $phone   = $student['parent_phone'];
    $name    = $student['name'];
    $time    = date('h:i A');

    if ($type === 'morning') {
        // Morning boarding SMS
        $msg = "Dear Parent, {$name} has boarded the MORNING school bus at {$time}. - BusTrack";
        $result = sendSMS($phone, $msg, 'morning_board', $student['student_id'], $db);
        $result['preview'] = $msg;
        return $result;
    }

    if ($type === 'evening') {
        // Evening boarding SMS
        $msg = "Dear Parent, {$name} has boarded the EVENING school bus at {$time} and is on the way home. - BusTrack";
        $result = sendSMS($phone, $msg, 'evening_board', $student['student_id'], $db);
        $result['preview'] = $msg;
        return $result;
    }

    return ['sent' => false];
}

// Check for absences and send alerts (called via cron job typically)
// See: backend/api/check_absences.php
function checkAndAlertAbsent(PDO $db): void {
    $date = date('Y-m-d');
    // Students who boarded morning but NOT evening
    $stmt = $db->prepare("
        SELECT s.student_id, s.name, s.parent_phone, a.morning_time
        FROM attendance a
        JOIN students s ON a.student_id = s.student_id
        WHERE a.date = ? AND a.morning = 1 AND a.evening = 0
    ");
    $stmt->execute([$date]);
    foreach ($stmt->fetchAll() as $row) {
        $msg = "ALERT: {$row['name']} boarded the morning bus but has NOT boarded the evening bus yet. Please verify. - BusTrack";
        sendSMS($row['parent_phone'], $msg, 'evening_absent', $row['student_id'], $db);
    }
}

// ============================================
// SMS Sending Function (Fast2SMS)
// Replace API_KEY with your actual key
// ============================================
function sendSMS(string $phone, string $message, string $type, string $studentId, PDO $db): array {
    // Clean phone number
    $phone = preg_replace('/\D/', '', $phone);
    if (strlen($phone) === 10) $phone = '91' . $phone; // Add India country code

    $apiKey = 'YOUR_FAST2SMS_API_KEY'; // <-- Replace with your Fast2SMS key

    // For Twilio, replace with Twilio API call (see sms_helper.php)
    $url = 'https://www.fast2sms.com/dev/bulkV2';
    $data = [
        'route'   => 'q',          // Quick transactional route
        'message' => $message,
        'language'=> 'english',
        'flash'   => 0,
        'numbers' => $phone,
    ];

    // Log SMS attempt regardless
    $logStmt = $db->prepare("
        INSERT INTO sms_log (student_id, phone, message, type, status)
        VALUES (?, ?, ?, ?, 'pending')
    ");
    $logStmt->execute([$studentId, $phone, $message, $type]);
    $logId = $db->lastInsertId();

    // Skip real send in demo mode (when API key not set)
    if ($apiKey === 'YOUR_FAST2SMS_API_KEY') {
        $db->prepare("UPDATE sms_log SET status='sent', api_response='DEMO_MODE' WHERE id=?")->execute([$logId]);
        return ['sent' => true, 'message' => 'Demo mode - SMS logged'];
    }

    // Real API call
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_HTTPHEADER     => [
            'authorization: ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT        => 10,
    ]);
    $response = curl_exec($ch);
    $error    = curl_error($ch);
    curl_close($ch);

    $success = !$error && $response;
    $db->prepare("UPDATE sms_log SET status=?, api_response=? WHERE id=?")
       ->execute([$success ? 'sent' : 'failed', $response ?: $error, $logId]);

    return ['sent' => $success, 'message' => $response];
}
