<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

$id = $_GET['id'] ?? '';

$errors = [];

$priorities = ['low', 'medium', 'high'];
$statuses = ['pending', 'in_progress', 'completed'];

// Fetch existing task
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ?");
$stmt->execute([$id]);

$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    showError("Task not found.", 404, "dashboard.php", "Back to Dashboard");
}

// Store original due date
$oldDueDate = $task['due_date'];

// Fetch employees
$stmt = $pdo->prepare(
    "SELECT id, name FROM users
     WHERE role = 'employee'
     ORDER BY name"
);

$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Existing task values
$title = $task['title'];
$description = $task['description'];
$assignedTo = $task['assigned_to'];
$priority = $task['priority'];
$status = $task['status'];
$dueDate = $task['due_date'];

// Update task
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $assignedTo = $_POST['assigned_to'] ?? '';
    $priority = $_POST['priority'] ?? '';
    $status = $_POST['status'] ?? '';
    $dueDate = $_POST['due_date'] ?? '';

    // Validate title
    if ($title === '') {

        $errors[] = "Title is required.";

    } elseif (mb_strlen($title) > 150) {

        $errors[] = "Title cannot exceed 150 characters.";

    }

    // Validate employee
    $stmt = $pdo->prepare(
        "SELECT id FROM users
         WHERE id = ? AND role = 'employee'"
    );

    $stmt->execute([$assignedTo]);

    if (!$stmt->fetch()) {

        $errors[] = "Please select a valid employee.";

    }

    // Validate priority
    if (!in_array($priority, $priorities, true)) {

        $errors[] = "Invalid priority.";

    }

    // Validate status
    if (!in_array($status, $statuses, true)) {

        $errors[] = "Invalid status.";

    }

    // Validate due date
    if ($dueDate === '') {

        $errors[] = "Due date is required.";

    } else {

        $date = DateTime::createFromFormat('Y-m-d', $dueDate);

        if (!$date || $date->format('Y-m-d') !== $dueDate) {

            $errors[] = "Invalid due date.";

        } elseif ($dueDate !== $oldDueDate && $dueDate < date('Y-m-d')) {

            $errors[] = "New due date cannot be in the past.";

        }

    }

    // Update if there are no validation errors
    if (empty($errors)) {

        $sql = "UPDATE tasks
                SET title = ?,
                    description = ?,
                    assigned_to = ?,
                    priority = ?,
                    status = ?,
                    due_date = ?,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $title,
            $description,
            $assignedTo,
            $priority,
            $status,
            $dueDate,
            $id
        ]);

        header("Location: dashboard.php");
        exit;

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Edit Task</title>

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body class="bg-gray-100 min-h-screen">

    <!-- Header -->

    <header class="bg-white shadow-sm">

        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">

            <h1 class="text-xl font-bold text-gray-800">
                Admin Dashboard
            </h1>

            <div class="flex items-center gap-4">

                <span class="text-gray-600">
                    Welcome, <?= htmlspecialchars($_SESSION['name']) ?>
                </span>

                <a href="../logout.php"
                   class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">

                    Logout

                </a>

            </div>

        </div>

    </header>

    <!-- Main Content -->

    <main class="max-w-2xl mx-auto px-6 py-8">

        <div class="bg-white p-8 rounded-xl shadow-md">

            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                Edit Task
            </h2>

            <!-- Validation Errors -->

            <?php if (!empty($errors)) { ?>

                <div class="bg-red-100 text-red-700 p-4 rounded-lg mb-5">

                    <?php foreach ($errors as $error) { ?>

                        <p><?= htmlspecialchars($error) ?></p>

                    <?php } ?>

                </div>

            <?php } ?>

            <!-- Edit Task Form -->

            <form method="POST" class="space-y-5">

                <!-- Title -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Task Title
                    </label>

                    <input
                        type="text"
                        name="title"
                        value="<?= htmlspecialchars($title) ?>"
                        required
                        maxlength="150"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2">

                </div>

                <!-- Description -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Description
                    </label>

                    <textarea
                        name="description"
                        rows="4"
                        class="w-full border border-gray-300 rounded-lg px-4 py-2"><?= htmlspecialchars($description ?? '') ?></textarea>

                </div>

                <!-- Employee -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Assign To
                    </label>

                    <select
                        name="assigned_to"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2">

                        <option value="">Select Employee</option>

                        <?php foreach ($employees as $employee) { ?>

                            <option
                                value="<?= htmlspecialchars($employee['id']) ?>"
                                <?php if ($assignedTo === $employee['id']) echo 'selected'; ?>>

                                <?= htmlspecialchars($employee['name']) ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <!-- Priority -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Priority
                    </label>

                    <select
                        name="priority"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2">

                        <?php foreach ($priorities as $item) { ?>

                            <option
                                value="<?= $item ?>"
                                <?php if ($priority === $item) echo 'selected'; ?>>

                                <?= ucfirst($item) ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <!-- Status -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Status
                    </label>

                    <select
                        name="status"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2">

                        <?php foreach ($statuses as $item) { ?>

                            <option
                                value="<?= $item ?>"
                                <?php if ($status === $item) echo 'selected'; ?>>

                                <?= ucwords(str_replace('_', ' ', $item)) ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <!-- Due Date -->

                <div>

                    <label class="block text-gray-700 font-medium mb-2">
                        Due Date
                    </label>

                    <input
                        type="date"
                        name="due_date"
                        id="due_date"
                        value="<?= htmlspecialchars($dueDate ?? '') ?>"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2">

                </div>

                <!-- Buttons -->

                <div class="flex gap-3 pt-4">

                    <button
                        type="submit"
                        class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">

                        Update Task

                    </button>

                    <a href="dashboard.php"
                       class="bg-gray-200 text-gray-700 px-6 py-2 rounded-lg hover:bg-gray-300">

                        Cancel

                    </a>

                </div>

            </form>

        </div>

    </main>

    <!-- Client-side Due Date Validation -->

    <script>

        var dueDate = document.getElementById("due_date");

        var oldDate = <?= json_encode($oldDueDate) ?>;

        var today = <?= json_encode(date('Y-m-d')) ?>;

        function validateDueDate() {

            if (dueDate.value !== "" &&
                dueDate.value !== oldDate &&
                dueDate.value < today) {

                dueDate.setCustomValidity(
                    "New due date cannot be in the past."
                );

            } else {

                dueDate.setCustomValidity("");

            }

        }

        dueDate.addEventListener("input", validateDueDate);

        validateDueDate();

    </script>

</body>

</html>