<?php
require_once 'config.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? '';

$stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
$stmt->execute([$id]);

echo json_encode(["success" => true]);
?>