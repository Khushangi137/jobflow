<?php
require_once 'config.php';
header("Content-Type: application/json");

$data = json_decode(file_get_contents('php://input'), true);
$id = $data['id'] ?? '';
$status = $data['status'] ?? '';

if (empty($id) || empty($status)) {
    echo json_encode(["success" => false, "message" => "ID and status required"]);
    exit;
}

// Update status
$stmt = $pdo->prepare("UPDATE applications SET status = ? WHERE id = ?");
if ($stmt->execute([$status, $id])) {
    
    // Get application details for notification
    $stmt2 = $pdo->prepare("SELECT a.*, u.name as user_name, u.email as user_email 
                            FROM applications a 
                            JOIN users u ON a.user_id = u.id 
                            WHERE a.id = ?");
    $stmt2->execute([$id]);
    $app = $stmt2->fetch(PDO::FETCH_ASSOC);
    
    if ($app) {
        // Create notification message
        if ($status == 'approved') {
            $message = "🎉 CONGRATULATIONS! 🎉\n\n";
            $message .= "Dear {$app['applicant_name']},\n\n";
            $message .= "Your application for '{$app['job_title']}' at {$app['company']} has been APPROVED!\n\n";
            $message .= "Our HR team will contact you soon.\n\n";
            $message .= "Best regards,\nJobPortal Team";
        } else {
            $message = "Dear {$app['applicant_name']},\n\n";
            $message .= "Your application for '{$app['job_title']}' at {$app['company']} has been REJECTED.\n\n";
            $message .= "Thank you for your interest.\n\n";
            $message .= "Best regards,\nJobPortal Team";
        }
        
        // Save notification
        $stmt3 = $pdo->prepare("INSERT INTO notifications (user_id, message, status) VALUES (?, ?, ?)");
        $stmt3->execute([$app['user_id'], $message, $status]);
    }
    
    echo json_encode(["success" => true, "message" => "Application {$status}!"]);
} else {
    echo json_encode(["success" => false, "message" => "Update failed"]);
}
?>