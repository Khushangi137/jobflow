<?php
require_once 'config.php';
header("Content-Type: application/json");

$sql = "SELECT id, name, email, phone, created_at FROM users ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "users" => $users]);
?>