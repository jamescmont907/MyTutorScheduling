<?php
header('Content-Type: application/json');

// Example using PDO (works for both PostgreSQL and MySQL)
$pdo = new PDO('pgsql:host=localhost;dbname=your_db', 'user', 'password');
$stmt = $pdo->query("SELECT id, title, start_time AS start, end_time AS end FROM sessions");

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));