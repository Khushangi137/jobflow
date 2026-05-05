<?php
require_once 'config.php';
header("Content-Type: application/json");

$category = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';
$location = $_GET['location'] ?? '';

$sql = "SELECT * FROM jobs WHERE 1=1";
$params = [];

if (!empty($category)) {
    $sql .= " AND category = ?";
    $params[] = $category;
}

if (!empty($search)) {
    $sql .= " AND (title LIKE ? OR company LIKE ? OR skills LIKE ?)";
    $term = "%$search%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if (!empty($location)) {
    $sql .= " AND location LIKE ?";
    $params[] = "%$location%";
}

$sql .= " ORDER BY featured DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "jobs" => $jobs]);
?>