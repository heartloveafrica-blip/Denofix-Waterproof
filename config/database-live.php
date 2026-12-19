
<?php

$host = "sql306.infinityfree.com";
$dbname = "YOUR_FULL_INFINITYFREE_DATABASE_NAME";
$username = "if0_43736450";
$password = "YOUR_INFINITYFREE_DATABASE_PASSWORD";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=3306;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed. Please check your configuration.");
}
