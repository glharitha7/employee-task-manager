
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Common error page
function showError($message, $statusCode, $link = '', $linkText = '')
{
    http_response_code($statusCode);
    ?>

    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>Access Denied</title>

        <link rel="stylesheet" href="../assets/style.css">
    </head>

    <body class="min-h-screen flex items-center justify-center bg-gray-100 px-4">

        <div class="bg-white p-8 rounded-xl shadow-md text-center max-w-md w-full">

            <h2 class="text-2xl font-bold text-red-600 mb-4">
                Access Denied
            </h2>

            <p class="text-gray-600 mb-6">
                <?= htmlspecialchars($message) ?>
            </p>

            <?php if ($link !== '') { ?>

                <a href="<?= htmlspecialchars($link) ?>"
                   class="inline-block bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">

                    <?= htmlspecialchars($linkText) ?>

                </a>

            <?php } ?>

        </div>

    </body>
    </html>

    <?php
    exit;
}

// Authentication
function requireLogin()
{
    if (empty($_SESSION['user_id'])) {

        showError(
            "Please login to access this page.",
            401,
            "../login.php",
            "Go to Login"
        );

    }
}

// Role-based authorization
function requireRole($role)
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== $role) {

        showError(
            "You are not authorized to access this page.",
            403
        );

    }
}
