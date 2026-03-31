<?php
// ============================================
// BusTrack – Login API
// File: backend/api/login.php
// POST: username/student_id + password + role
// ============================================

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'POST method required');
}

session_start();

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$id       = trim($_POST['id']       ?? $input['id']       ?? '');
$password = trim($_POST['password'] ?? $input['password'] ?? '');
$role     = trim($_POST['role']     ?? $input['role']     ?? 'student');

if (empty($id) || empty($password)) {
    jsonResponse(false, 'ID and password are required');
}

$db = getDB();
$appBase = str_replace('\\', '/', dirname(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))));
$appBase = rtrim($appBase, '/');

if ($role === 'admin') {
    // Admin login
    $stmt = $db->prepare("SELECT * FROM admin_users WHERE username = ? LIMIT 1");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if (!$user || $user['password'] !== hash('sha256', $password)) {
        jsonResponse(false, 'Invalid admin credentials');
    }

    $_SESSION['role']     = 'admin';
    $_SESSION['username'] = $user['username'];
    jsonResponse(true, 'Admin login successful', [
        'role'     => 'admin',
        'name'     => $user['name'],
        'redirect' => $appBase . '/admin/dashboard.html'
    ]);

} else {
    // Student login
    $stmt = $db->prepare("
        SELECT s.*, b.bus_number, b.start_point, b.end_point, b.total_seats
        FROM students s
        LEFT JOIN bus_routes b ON s.route = b.route_name
        WHERE s.student_id = ? AND s.active = 1
        LIMIT 1
    ");
    $stmt->execute([$id]);
    $student = $stmt->fetch();

    if (!$student || $student['password'] !== hash('sha256', $password)) {
        jsonResponse(false, 'Invalid student credentials');
    }

    $_SESSION['role']       = 'student';
    $_SESSION['student_id'] = $student['student_id'];
    $_SESSION['name']       = $student['name'];
    jsonResponse(true, 'Student login successful', [
        'role'       => 'student',
        'student_id' => $student['student_id'],
        'name'       => $student['name'],
        'route'      => $student['route'],
        'bus_number' => $student['bus_number'],
        'start_point'=> $student['start_point'],
        'end_point'  => $student['end_point'],
        'total_seats'=> $student['total_seats'],
        'redirect'   => $appBase . '/student/dashboard.html'
    ]);
}
