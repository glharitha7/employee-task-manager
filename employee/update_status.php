<?php

require_once '../config/auth.php';

header('Content-Type: application/json');

function respond($code, $success, $message)
{
    http_response_code($code);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

if (empty($_SESSION['user_id'])) {
    respond(401, false, 'Please login.');
}

if (($_SESSION['role'] ?? '') !== 'employee') {
    respond(403, false, 'Access denied.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, false, 'Method not allowed.');
}

require_once '../config/db.php';

$id = $_POST['id'] ?? '';
$status = $_POST['status'] ?? '';
$userId = $_SESSION['user_id'];

$statuses = ['pending', 'in_progress', 'completed'];

if ($id === '' || !in_array($status, $statuses, true)) {
    respond(400, false, 'Invalid task or status.');
}

try {

    // Verify task ownership
    $stmt = $pdo->prepare(
        "SELECT id FROM tasks
         WHERE id = ? AND assigned_to = ?"
    );

    $stmt->execute([$id, $userId]);

    if (!$stmt->fetch()) {
        respond(403, false, 'Task not found or access denied.');
    }

    // Update only the status of the employee's own task
    $stmt = $pdo->prepare(
        "UPDATE tasks
         SET status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND assigned_to = ?"
    );

    $stmt->execute([$status, $id, $userId]);

    respond(200, true, 'Task status updated successfully.');

} catch (PDOException $e) {

    respond(500, false, 'Unable to update task.');

}