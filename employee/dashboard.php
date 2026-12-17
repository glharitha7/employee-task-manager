<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('employee');
require_once __DIR__ . '/../config/db.php';

$userId = $_SESSION['user_id'];

$statuses = ['pending', 'in_progress', 'completed'];
$priorities = ['low', 'medium', 'high'];

// Search and Filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$priority = $_GET['priority'] ?? '';

$where = ['assigned_to = ?'];
$params = [$userId];

if ($search !== '') {
    $where[] = 'title LIKE ?';
    $params[] = "%$search%";
}

if (in_array($status, $statuses, true)) {
    $where[] = 'status = ?';
    $params[] = $status;
}

if (in_array($priority, $priorities, true)) {
    $where[] = 'priority = ?';
    $params[] = $priority;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

// Pagination
$limit = 5;
$page = max(1, (int)($_GET['page'] ?? 1));

// Count total tasks
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM tasks $whereSql"
);

$stmt->execute($params);
$totalTasks = $stmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalTasks / $limit));

$page = min($page, $totalPages);

$offset = ($page - 1) * $limit;

// Fetch employee tasks
$stmt = $pdo->prepare(
    "SELECT * FROM tasks
     $whereSql
     ORDER BY created_at DESC, id DESC
     LIMIT $limit OFFSET $offset"
);

$stmt->execute($params);
$tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retain filters during pagination
$queryParams = http_build_query([
    'search' => $search,
    'status' => $status,
    'priority' => $priority
]);

// Calculate displayed task range
$start = 0;

if ($totalTasks > 0) {
    $start = $offset + 1;
}

$end = min($offset + $limit, $totalTasks);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Employee Dashboard</title>

    <link rel="stylesheet" href="../assets/style.css">

</head>

<body class="bg-gray-100 min-h-screen">

    <!-- Header -->

    <header class="bg-white shadow">

        <div class="max-w-7xl mx-auto p-5 flex flex-wrap justify-between items-center gap-3">

            <h1 class="text-xl font-bold">
                Employee Dashboard
            </h1>

            <div class="flex items-center gap-4">

                <span>
                    Welcome, <?= htmlspecialchars($_SESSION['name']) ?>
                </span>

                <a href="../logout.php"
                   class="bg-red-600 text-white px-4 py-2 rounded">

                    Logout

                </a>

            </div>

        </div>

    </header>

    <!-- Main Content -->

    <main class="max-w-7xl mx-auto p-6">

        <h2 class="text-2xl font-bold mb-5">
            My Tasks
        </h2>

        <!-- AJAX Success and Error Message -->

        <div id="message" role="status" class="hidden"></div>

        <!-- Search and Filters -->

        <form method="GET"
              class="bg-white p-5 rounded-xl mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">

            <input type="text"
                   name="search"
                   placeholder="Search task title"
                   value="<?= htmlspecialchars($search) ?>"
                   class="border rounded p-2">

            <!-- Status Filter -->

            <select name="status" class="border rounded p-2">

                <option value="">All Status</option>

                <?php foreach ($statuses as $item) { ?>

                    <option value="<?= $item ?>"
                        <?php if ($status === $item) echo 'selected'; ?>>

                        <?= ucwords(str_replace('_', ' ', $item)) ?>

                    </option>

                <?php } ?>

            </select>

            <!-- Priority Filter -->

            <select name="priority" class="border rounded p-2">

                <option value="">All Priority</option>

                <?php foreach ($priorities as $item) { ?>

                    <option value="<?= $item ?>"
                        <?php if ($priority === $item) echo 'selected'; ?>>

                        <?= ucfirst($item) ?>

                    </option>

                <?php } ?>

            </select>

            <!-- Search and Reset Buttons -->

            <div class="flex gap-2">

                <button type="submit"
                        class="bg-blue-600 text-white px-4 py-2 rounded">

                    Search

                </button>

                <a href="dashboard.php"
                   class="bg-gray-200 px-4 py-2 rounded">

                    Reset

                </a>

            </div>

        </form>

        <!-- Tasks Table -->

        <div class="bg-white rounded-xl shadow overflow-x-auto">

            <table class="w-full text-left">

                <thead class="bg-gray-50 border-b">

                    <tr>

                        <th class="p-4">Title</th>

                        <th class="p-4">Description</th>

                        <th class="p-4">Priority</th>

                        <th class="p-4">Due Date</th>

                        <th class="p-4">Status</th>

                    </tr>

                </thead>

                <tbody class="divide-y">

                    <?php if (count($tasks) > 0) { ?>

                        <?php foreach ($tasks as $task) { ?>

                            <tr class="hover:bg-gray-50">

                                <td class="p-4">
                                    <?= htmlspecialchars($task['title']) ?>
                                </td>

                                <td class="p-4">
                                    <?= htmlspecialchars($task['description'] ?? '') ?>
                                </td>

                                <td class="p-4">
                                    <?= ucfirst(htmlspecialchars($task['priority'])) ?>
                                </td>

                                <td class="p-4">
                                    <?= htmlspecialchars($task['due_date'] ?? '') ?>
                                </td>

                                <td class="p-4">

                                    <select
                                        class="status-select border rounded p-2"
                                        data-id="<?= htmlspecialchars($task['id']) ?>"
                                        data-status="<?= htmlspecialchars($task['status']) ?>">

                                        <?php foreach ($statuses as $item) { ?>

                                            <option value="<?= $item ?>"
                                                <?php if ($task['status'] === $item) echo 'selected'; ?>>

                                                <?= ucwords(str_replace('_', ' ', $item)) ?>

                                            </option>

                                        <?php } ?>

                                    </select>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>

                            <td colspan="5"
                                class="p-6 text-center text-gray-500">

                                No tasks found.

                            </td>

                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <!-- Pagination -->

        <div class="flex flex-col md:flex-row justify-between items-center gap-4 mt-6">

            <!-- Total Tasks -->

            <div class="text-sm text-gray-600">

                Showing <strong><?= $start ?></strong>
                to <strong><?= $end ?></strong>
                of <strong><?= $totalTasks ?></strong> tasks

            </div>

            <!-- Page Numbers -->

            <div class="flex flex-wrap items-center gap-2">

                <!-- Previous Button -->

                <?php if ($page > 1) { ?>

                    <a href="?page=<?= $page - 1 ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       class="bg-white border px-4 py-2 rounded-lg hover:bg-gray-100">

                        Previous

                    </a>

                <?php } ?>

                <!-- Numbered Page Buttons -->

                <?php for ($i = 1; $i <= $totalPages; $i++) { ?>

                    <?php

                    if ($page == $i) {
                        $pageClass = "bg-blue-600 text-white border-blue-600";
                    } else {
                        $pageClass = "bg-white text-gray-700 hover:bg-gray-100";
                    }

                    ?>

                    <a href="?page=<?= $i ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       class="px-4 py-2 rounded-lg border <?= $pageClass ?>"
                       <?php if ($page == $i) echo 'aria-current="page"'; ?>>

                        <?= $i ?>

                    </a>

                <?php } ?>

                <!-- Next Button -->

                <?php if ($page < $totalPages) { ?>

                    <a href="?page=<?= $page + 1 ?>&amp;<?= htmlspecialchars($queryParams) ?>"
                       class="bg-white border px-4 py-2 rounded-lg hover:bg-gray-100">

                        Next

                    </a>

                <?php } ?>

            </div>

            <!-- Current Page -->

            <div class="text-sm text-gray-600">

                Page <?= $page ?> of <?= $totalPages ?>

            </div>

        </div>

    </main>

    <!-- jQuery -->

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- AJAX Status Update -->

    <script src="../assets/script.js"></script>

</body>

</html>