<?php
require_once 'config.php';
header("Content-Type: application/json");

$sql = "SELECT a.*, u.name as user_name 
        FROM applications a 
        LEFT JOIN users u ON a.user_id = u.id 
        ORDER BY a.applied_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "applications" => $applications]);
?>