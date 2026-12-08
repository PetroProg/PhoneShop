<?php

$host = getenv('DB_HOST') ?: 'db';
$dbname = getenv('DB_NAME');
$user = getenv('DB_USER');
$pass = getenv('DB_PASS');

if ($dbname === false || $user === false || $pass === false) {
    error_log("Database configuration error: missing DB_NAME, DB_USER, or DB_PASS environment variables.");
    http_response_code(500);
    die("Erreur de configuration du serveur.");
}

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    http_response_code(500);
    die("Une erreur interne est survenue. Veuillez réessayer plus tard.");
}
