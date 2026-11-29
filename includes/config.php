<?php
$host = "localhost";
$dbname = "gestion_besoins";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Database connection failed in gestion-besoins (PDO code: " . $e->getCode() . ").");
    http_response_code(503);
    exit("Le service est temporairement indisponible.");
}
