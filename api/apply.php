<?php
require_once 'config.php';
session_start();
header("Content-Type: application/json");

error_log("=== APPLY PHP STARTED ===");

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Please login first"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
error_log("Received data: " . print_r($data, true));

$job_id = $data['job_id'] ?? 0;
$job_title = $data['job_title'] ?? '';
$company = $data['company'] ?? '';
$location = $data['location'] ?? '';
$salary = $data['salary'] ?? '';
$applicant_name = $data['applicant_name'] ?? '';
$applicant_email = $data['applicant_email'] ?? '';
$applicant_phone = $data['applicant_phone'] ?? '';
$cover_letter = $data['cover_letter'] ?? '';
$user_id = $_SESSION['user_id'];

if (empty($job_id) || empty($applicant_name) || empty($applicant_email) || empty($applicant_phone)) {
    echo json_encode(["success" => false, "message" => "All fields required"]);
    exit;
}

// Check if already applied
$stmt = $pdo->prepare("SELECT id FROM applications WHERE user_id = ? AND job_id = ?");
$stmt->execute([$user_id, $job_id]);
if ($stmt->fetch()) {
    echo json_encode(["success" => false, "message" => "You have already applied for this job"]);
    exit;
}

// First, check if applications table exists, if not create it
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS applications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT,
        job_id INT,
        job_title VARCHAR(200),
        company VARCHAR(200),
        location VARCHAR(100),
        salary VARCHAR(50),
        applicant_name VARCHAR(100) NOT NULL,
        applicant_email VARCHAR(100) NOT NULL,
        applicant_phone VARCHAR(20) NOT NULL,
        cover_letter TEXT,
        status VARCHAR(50) DEFAULT 'pending',
        applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch(PDOException $e) {
    error_log("Table creation error: " . $e->getMessage());
}

// Save application
$sql = "INSERT INTO applications (user_id, job_id, job_title, company, location, salary, applicant_name, applicant_email, applicant_phone, cover_letter, status, applied_at) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";

$stmt = $pdo->prepare($sql);
$result = $stmt->execute([$user_id, $job_id, $job_title, $company, $location, $salary, $applicant_name, $applicant_email, $applicant_phone, $cover_letter]);

if ($result) {
    error_log("Application saved successfully!");
    echo json_encode(["success" => true, "message" => "Application submitted successfully!"]);
} else {
    error_log("Database error: " . print_r($stmt->errorInfo(), true));
    echo json_encode(["success" => false, "message" => "Database error: " . $stmt->errorInfo()[2]]);
}
?>