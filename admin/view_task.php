<?php

require_once '../config/auth.php';
requireRole('admin');
require_once '../config/db.php';

$id = $_GET['id'] ?? '';

$stmt = $pdo->prepare(
    "SELECT tasks.*, users.name AS employee_name
     FROM tasks
     INNER JOIN users ON tasks.assigned_to = users.id
     WHERE tasks.id = ?"
);

$stmt->execute([$id]);
$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    http_response_code(404);
    exit('Task not found.');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>View Task</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body class="bg-gray-100 min-h-screen">

<div class="max-w-xl mx-auto mt-10 bg-white p-6 rounded-xl shadow">

    <h1 class="text-2xl font-bold mb-6">Task Details</h1>

    <div class="space-y-4">

        <p>
            <strong>Title:</strong>
            <?= htmlspecialchars($task['title']) ?>
        </p>

        <p>
            <strong>Description:</strong>
            <?= htmlspecialchars($task['description'] ?? '') ?>
        </p>

        <p>
            <strong>Employee:</strong>
            <?= htmlspecialchars($task['employee_name']) ?>
        </p>

        <p>
            <strong>Priority:</strong>
            <?= ucfirst(htmlspecialchars($task['priority'])) ?>
        </p>

        <p>
            <strong>Status:</strong>
            <?= ucwords(str_replace('_', ' ', htmlspecialchars($task['status']))) ?>
        </p>

        <p>
            <strong>Due Date:</strong>
            <?= htmlspecialchars($task['due_date'] ?? '') ?>
        </p>

    </div>

    <a href="dashboard.php"
       class="inline-block mt-6 bg-blue-600 text-white px-5 py-2 rounded">
        Back
    </a>

</div>
</body>
</html>