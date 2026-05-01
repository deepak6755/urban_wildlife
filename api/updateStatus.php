<?php
// api/updateStatus.php - Worker updates report status
require_once 'config.php';

// Only allow PUT/POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $_SERVER['REQUEST_METHOD'] !== 'PUT') {
    sendResponse(false, 'Method not allowed. Use POST or PUT.', null, 405);
}

// Get input data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Validate required fields
$report_id = isset($input['report_id']) ? (int)$input['report_id'] : 0;
$status = $input['status'] ?? '';
$completion_notes = $input['completion_notes'] ?? '';
$worker_id = isset($input['worker_id']) ? (int)$input['worker_id'] : null;

if ($report_id <= 0) {
    sendResponse(false, 'Valid report ID is required', null, 400);
}

$validStatuses = ['pending', 'assigned', 'in_progress', 'resolved'];
if (!in_array($status, $validStatuses)) {
    sendResponse(false, 'Invalid status. Allowed: pending, assigned, in_progress, resolved', null, 400);
}

try {
    $pdo = getDBConnection();
    
    // Update the report
    $query = "UPDATE wildlife_reports SET status = ?, completion_notes = ?, updated_at = NOW()";
    $params = [$status, $completion_notes];
    
    if ($worker_id) {
        $query .= ", assigned_worker_id = ?";
        $params[] = $worker_id;
    }
    
    $query .= " WHERE id = ?";
    $params[] = $report_id;
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    
    if ($stmt->rowCount() > 0) {
        sendResponse(true, 'Report status updated successfully', [
            'report_id' => $report_id,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
    } else {
        sendResponse(false, 'Report not found or no changes made', null, 404);
    }
    
} catch(PDOException $e) {
    sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
}
?>