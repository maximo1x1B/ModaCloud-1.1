<?php
function getDB(): PDO {
    $host = getenv('MYSQL_HOST')     ?: 'localhost';
    $db   = getenv('MYSQL_DATABASE') ?: 'modacloud';
    $user = getenv('MYSQL_USER')     ?: 'root';
    $pass = getenv('MYSQL_PASSWORD') ?: '';

    $dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
    }
}