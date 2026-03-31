<?php
// ============================================
// BusTrack – Student Management API
// File: backend/api/students.php
// GET: list students | POST: add student | DELETE: remove
// ============================================

require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit(0); }

$db = getDB();

// GET – List students
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $route = $_GET['route'] ?? null;
    $busNumber = $_GET['bus_number'] ?? null;
    $search = $_GET['search'] ?? null;

    $sql = "
        SELECT s.student_id, s.name, s.class, s.route, s.parent_phone, s.active, s.created_at,
               b.bus_number, b.start_point, b.end_point, b.total_seats
        FROM students s
        LEFT JOIN bus_routes b ON s.route = b.route_name
        WHERE 1=1
    ";
    $params = [];

    if ($route) { $sql .= " AND s.route = ?"; $params[] = $route; }
    if ($busNumber) { $sql .= " AND b.bus_number = ?"; $params[] = $busNumber; }
    if ($search) {
        $sql .= " AND (s.name LIKE ? OR s.student_id LIKE ? OR b.bus_number LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $sql .= " ORDER BY s.name";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    jsonResponse(true, 'Students fetched', ['data' => $stmt->fetchAll(), 'count' => $stmt->rowCount()]);
}

// POST – Add student
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
    $student_id   = trim($_POST['student_id']   ?? $input['student_id']   ?? '');
    $name         = trim($_POST['name']         ?? $input['name']         ?? '');
    $class        = trim($_POST['class']        ?? $input['class']        ?? '');
    $route        = trim($_POST['route']        ?? $input['route']        ?? '');
    $parent_phone = trim($_POST['parent_phone'] ?? $input['parent_phone'] ?? '');
    $password     = trim($_POST['password']     ?? $input['password']     ?? 'student123');

    if (!$student_id || !$name || !$parent_phone) {
        jsonResponse(false, 'register number, name, and parent_phone are required');
    }

    // Check duplicate
    $check = $db->prepare("SELECT id FROM students WHERE student_id = ?");
    $check->execute([$student_id]);
    if ($check->fetch()) {
        jsonResponse(false, 'Student ID already exists');
    }

    $hashedPass = hash('sha256', $password);
    $stmt = $db->prepare("
        INSERT INTO students (student_id, name, class, route, parent_phone, password)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$student_id, $name, $class, $route, $parent_phone, $hashedPass]);
    jsonResponse(true, 'Student added successfully', ['student_id' => $student_id]);
}

// DELETE – Remove student
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    $student_id = $_GET['student_id'] ?? '';
    if (!$student_id) jsonResponse(false, 'student_id required');

    $stmt = $db->prepare("UPDATE students SET active = 0 WHERE student_id = ?");
    $stmt->execute([$student_id]);
    jsonResponse(true, 'Student deactivated');
}
