<?php
require_once '../config/auth.php';
requireRole('admin');
require_once '../config/db.php';

$employees = $pdo->query(
    "SELECT id, name FROM users WHERE role = 'employee'"
)->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assigned_to = $_POST['assigned_to'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $due_date = $_POST['due_date'] ?? '';

    $stmt = $pdo->prepare(
        "SELECT id FROM users WHERE id = ? AND role = 'employee'"
    );
    $stmt->execute([$assigned_to]);

    $date = DateTime::createFromFormat('!Y-m-d', $due_date);

    if ($title === '' || mb_strlen($title) > 150) {
        $error = 'Title is required and must not exceed 150 characters.';
    } elseif (!$stmt->fetch()) {
        $error = 'Invalid employee.';
    } elseif (!in_array($priority, ['low', 'medium', 'high'], true)) {
        $error = 'Invalid priority.';
    } elseif (!$date || $date->format('Y-m-d') !== $due_date
        || $due_date < date('Y-m-d')) {
        $error = 'Invalid due date.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO tasks
            (id, title, description, assigned_to, priority, status, due_date)
            VALUES (UUID(), ?, ?, ?, ?, 'pending', ?)"
        );

        $stmt->execute([
            $title, $description, $assigned_to, $priority, $due_date
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Task</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="bg-gray-100 min-h-screen">

<div class="max-w-xl mx-auto mt-10 bg-white p-6 rounded-xl shadow">

    <h1 class="text-2xl font-bold mb-5">Add Task</h1>

    <?php if ($error) { ?>
        <p class="text-red-600 mb-4">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php } ?>

    <form method="POST" class="space-y-4">

        <label>Title</label>
        <input type="text" name="title" required maxlength="150"
               class="w-full border rounded p-2">

        <label>Description</label>
        <textarea name="description"
                  class="w-full border rounded p-2"></textarea>

        <label>Assign Employee</label>
        <select name="assigned_to" required class="w-full border rounded p-2">
            <option value="">Select Employee</option>

            <?php foreach ($employees as $employee) { ?>
                <option value="<?= htmlspecialchars($employee['id']) ?>">
                    <?= htmlspecialchars($employee['name']) ?>
                </option>
            <?php } ?>

        </select>

        <label>Priority</label>
        <select name="priority" class="w-full border rounded p-2">
            <option value="low">Low</option>
            <option value="medium">Medium</option>
            <option value="high">High</option>
        </select>

        <label>Due Date</label>
        <input type="date" name="due_date" required
               min="<?= date('Y-m-d') ?>"
               class="w-full border rounded p-2">

        <button class="bg-blue-600 text-white px-5 py-2 rounded">
            Create Task
        </button>

        <a href="dashboard.php" class="text-gray-600 ml-3">Cancel</a>

    </form>
</div>
</body>
</html>