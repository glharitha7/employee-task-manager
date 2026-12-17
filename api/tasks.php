<?php

require_once __DIR__ . '/../config/auth.php';

header('Content-Type: application/json');

// Return JSON response
function respond($code, $data)
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// Check login
if (empty($_SESSION['user_id'])) {

    respond(401, [
        'success' => false,
        'message' => 'Unauthorized'
    ]);

}

// Allow only GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {

    respond(405, [
        'success' => false,
        'message' => 'Method not allowed'
    ]);

}

require_once __DIR__ . '/../config/db.php';

$role = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'];

$status = $_GET['status'] ?? '';

$statuses = ['pending', 'in_progress', 'completed'];

// Validate status
if ($status !== '' && !in_array($status, $statuses, true)) {

    respond(400, [
        'success' => false,
        'message' => 'Invalid status'
    ]);

}

$where = [];
$params = [];

// Role-based access
if ($role === 'employee') {

    $where[] = 'tasks.assigned_to = ?';
    $params[] = $userId;

} elseif ($role !== 'admin') {

    respond(403, [
        'success' => false,
        'message' => 'Access denied'
    ]);

}

// Status filter
if ($status !== '') {

    $where[] = 'tasks.status = ?';
    $params[] = $status;

}

$whereSql = '';

if (!empty($where)) {

    $whereSql = 'WHERE ' . implode(' AND ', $where);

}

// Fetch tasks
try {

    $sql = "SELECT tasks.*, users.name AS employee_name
            FROM tasks
            INNER JOIN users ON tasks.assigned_to = users.id
            $whereSql
            ORDER BY tasks.created_at DESC, tasks.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    respond(200, [
        'success' => true,
        'count' => count($tasks),
        'tasks' => $tasks
    ]);

} catch (PDOException $e) {

    respond(500, [
        'success' => false,
        'message' => 'Unable to fetch tasks'
    ]);

}