<?php

require_once '../config/auth.php';
requireRole('admin');
require_once '../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$id = $_POST['id'] ?? '';

if ($id === '') {
    http_response_code(400);
    exit('Task ID is required.');
}

$stmt = $pdo->prepare("DELETE FROM tasks WHERE id = ?");
$stmt->execute([$id]);

header('Location: dashboard.php');
exit;