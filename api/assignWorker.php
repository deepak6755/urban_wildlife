<?php
// api/assignWorker.php - Admin assigns worker to a report
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed. Use POST.', null, 405);
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Validate required fields
$report_id = isset($input['report_id']) ? (int)$input['report_id'] : 0;
$worker_id = isset($input['worker_id']) ? (int)$input['worker_id'] : 0;

if ($report_id <= 0) {
    sendResponse(false, 'Valid report ID is required', null, 400);
}

if ($worker_id <= 0) {
    sendResponse(false, 'Valid worker ID is required', null, 400);
}

try {
    $pdo = getDBConnection();
    
    // Check if worker exists and has worker role
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'worker'");
    $stmt->execute([$worker_id]);
    $worker = $stmt->fetch();
    
    if (!$worker) {
        sendResponse(false, 'Worker not found or user is not a worker', null, 404);
    }
    
    // Check if report exists
    $stmt = $pdo->prepare("SELECT id, title FROM wildlife_reports WHERE id = ?");
    $stmt->execute([$report_id]);
    $report = $stmt->fetch();
    
    if (!$report) {
        sendResponse(false, 'Report not found', null, 404);
    }
    
    // Assign worker to report
    $stmt = $pdo->prepare("UPDATE wildlife_reports SET assigned_worker_id = ?, status = 'assigned', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$worker_id, $report_id]);
    
    sendResponse(true, 'Worker assigned successfully', [
        'report_id' => $report_id,
        'report_title' => $report['title'],
        'worker_id' => $worker_id,
        'worker_name' => $worker['full_name'],
        'assigned_at' => date('Y-m-d H:i:s')
    ]);
    
} catch(PDOException $e) {
    sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
}
?>