
<?php

$host = "localhost";
$dbname = "employee_task_manager";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

} catch (PDOException $e) {
    die("Database connection failed.");
}
?>
