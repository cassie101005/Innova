<?php
function execDB()
{
    $host = 'localhost';
    $user = 'root';
    $pass = '';

    try {
        $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $sql = file_get_contents(__DIR__ . '/database/schema.sql');

        // Remove comments out of safety
        $pdo->exec($sql);
        echo "Database schema successfully imported!\n";
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
execDB();
