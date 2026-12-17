<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('admin');
require_once __DIR__ . '/../config/db.php';

// Get priority values from database
$priorityColumn = $pdo->query(
    "SHOW COLUMNS FROM tasks LIKE 'priority'"
)->fetch(PDO::FETCH_ASSOC);

preg_match("/^enum\('(.*)'\)$/", $priorityColumn['Type'], $priorityMatches);
$priorities = explode("','", $priorityMatches[1]);

// Get status values from database
$statusColumn = $pdo->query(
    "SHOW COLUMNS FROM tasks LIKE 'status'"
)->fetch(PDO::FETCH_ASSOC);

preg_match("/^enum\('(.*)'\)$/", $statusColumn['Type'], $statusMatches);
$statuses = explode("','", $statusMatches[1]);

// Search and filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';

$params = [];
$where = [];

if ($search !== '') {
    $where[] = "(tasks.title LIKE ? OR users.name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (in_array($status, $statuses, true)) {
    $where[] = "tasks.status = ?";
    $params[] = $status;
}

if (in_array($priority, $priorities, true)) {
    $where[] = "tasks.priority = ?";
    $params[] = $priority;
}

$whereSql = '';

if (!empty($where)) {
    $whereSql = "WHERE " . implode(" AND ", $where);
}

// Pagination
$limit = 5;
$page = max(1, (int)($_GET['page'] ?? 1));

// Count total tasks
$countSql = "SELECT COUNT(*)
             FROM tasks
             INNER JOIN users ON tasks.assigned_to = users.id
             $whereSql";

$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalTasks = $countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalTasks / $limit));

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

$offset = ($page - 1) * $limit;

// Fetch tasks
$sql = "SELECT tasks.*, users.name AS employee_name
        FROM tasks
        INNER JOIN users ON tasks.assigned_to = users.id
        $whereSql
        ORDER BY tasks.created_at DESC, tasks.id DESC
        LIMIT $limit OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body class="min-h-screen bg-gray-100">

    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <h1 class="text-xl font-bold text-gray-800">
                Admin Dashboard
            </h1>

            <div class="flex items-center gap-4">
                <span class="text-gray-600">
                    Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>
                </span>

                <a href="../logout.php"
                   class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-6 py-8">

        <h2 class="text-2xl font-bold text-gray-800 mb-6">
            All Tasks
        </h2>

        <a href="add_task.php"
           class="inline-block bg-blue-600 text-white px-5 py-2 rounded-lg mb-5 hover:bg-blue-700">
            + Add Task
        </a>

        <!-- Search and Filters -->
        <form method="GET" class="bg-white p-5 rounded-xl shadow-sm mb-6">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">

                <input
                    type="text"
                    name="search"
                    placeholder="Search task or employee"
                    value="<?php echo htmlspecialchars($search); ?>"
                    class="border border-gray-300 rounded-lg px-4 py-2 w-full"
                >

                <select
                    name="status"
                    class="border border-gray-300 rounded-lg px-4 py-2 w-full"
                >
                    <option value="">All Status</option>

                    <?php foreach ($statuses as $item) { ?>
                        <option
                            value="<?php echo htmlspecialchars($item); ?>"
                            <?php if ($status === $item) echo 'selected'; ?>
                        >
                            <?php echo ucwords(str_replace('_', ' ', htmlspecialchars($item))); ?>
                        </option>
                    <?php } ?>
                </select>

                <select
                    name="priority"
                    class="border border-gray-300 rounded-lg px-4 py-2 w-full"
                >
                    <option value="">All Priority</option>

                    <?php foreach ($priorities as $item) { ?>
                        <option
                            value="<?php echo htmlspecialchars($item); ?>"
                            <?php if ($priority === $item) echo 'selected'; ?>
                        >
                            <?php echo ucfirst(htmlspecialchars($item)); ?>
                        </option>
                    <?php } ?>
                </select>

                <div class="flex gap-2">
                    <button
                        type="submit"
                        class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700"
                    >
                        Search
                    </button>

                    <a
                        href="dashboard.php"
                        class="bg-gray-200 text-gray-700 px-5 py-2 rounded-lg hover:bg-gray-300"
                    >
                        Reset
                    </a>
                </div>

            </div>
        </form>

        <!-- Tasks Table -->
        <div class="bg-white rounded-xl shadow-sm overflow-x-auto">

            <table class="w-full text-left">

                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Task Title</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Employee</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Priority</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Status</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Due Date</th>
                        <th class="px-6 py-4 text-sm font-semibold text-gray-600">Actions</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    <?php if (count($tasks) > 0) { ?>

                        <?php foreach ($tasks as $task) { ?>

                            <tr class="hover:bg-gray-50">

                                <td class="px-6 py-4 text-gray-800">
                                    <?php echo htmlspecialchars($task['title']); ?>
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    <?php echo htmlspecialchars($task['employee_name']); ?>
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    <?php echo ucfirst(htmlspecialchars($task['priority'])); ?>
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    <?php echo ucwords(str_replace('_', ' ', htmlspecialchars($task['status']))); ?>
                                </td>

                                <td class="px-6 py-4 text-gray-600">
                                    <?php echo htmlspecialchars($task['due_date'] ?? ''); ?>
                                </td>

                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <a href="view_task.php?id=<?= urlencode($task['id']) ?>"
                                           class="text-blue-600 hover:underline">View</a>
                                        <a href="edit_task.php?id=<?= urlencode($task['id']) ?>"
                                           class="text-green-600 hover:underline">Edit</a>
                                        <form action="delete_task.php" method="POST"
                                              onsubmit="return confirm('Are you sure you want to delete this task?')">
                                            <input type="hidden" name="id"
                                                   value="<?= htmlspecialchars($task['id']) ?>">
                                            <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                        </form>
                                    </div>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                No tasks found.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- Pagination -->
        <?php
        $queryParams = http_build_query([
            'search' => $search,
            'status' => $status,
            'priority' => $priority
        ]);
        $start = $totalTasks > 0 ? $offset + 1 : 0;
        $end = min($offset + $limit, $totalTasks);
        ?>

        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mt-6">
            <div class="text-sm text-gray-600">
                Showing <strong><?= $start ?></strong> to <strong><?= $end ?></strong>
                of <strong><?= $totalTasks ?></strong> tasks
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <?php if ($page > 1) { ?>
                    <a href="?page=<?= $page - 1 ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       class="bg-white border px-4 py-2 rounded-lg hover:bg-gray-100">Previous</a>
                <?php } ?>

                <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                    <a href="?page=<?= $i ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       <?= $page == $i ? 'aria-current="page"' : '' ?>
                       class="px-4 py-2 rounded-lg border <?= $page == $i
                           ? 'bg-blue-600 text-white border-blue-600'
                           : 'bg-white text-gray-700 hover:bg-gray-100' ?>">
                        <?= $i ?>
                    </a>
                <?php } ?>

                <?php if ($page < $totalPages) { ?>
                    <a href="?page=<?= $page + 1 ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       class="bg-white border px-4 py-2 rounded-lg hover:bg-gray-100">Next</a>
                <?php } ?>
            </div>

            <div class="text-sm text-gray-600">
                Page <?= $page ?> of <?= $totalPages ?>
            </div>
        </div>

    </main>

</body>
</html>
