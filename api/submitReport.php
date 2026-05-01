<?php
// api/submitReport.php - User submits new wildlife report
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed. Use POST.', null, 405);
}

// Get POST data (supports both JSON and form-data)
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Validate required fields
$title = trim($input['title'] ?? '');
$description = trim($input['description'] ?? '');
$address = trim($input['address'] ?? '');
$issue_type = $input['issue_type'] ?? 'other';
$urgency = $input['urgency'] ?? 'medium';
$user_id = isset($input['user_id']) ? (int)$input['user_id'] : null;
$latitude = isset($input['latitude']) ? (float)$input['latitude'] : null;
$longitude = isset($input['longitude']) ? (float)$input['longitude'] : null;

if (empty($title)) {
    sendResponse(false, 'Title is required', null, 400);
}

if (empty($description)) {
    sendResponse(false, 'Description is required', null, 400);
}

if (empty($address)) {
    sendResponse(false, 'Address is required', null, 400);
}

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO wildlife_reports (user_id, title, description, issue_type, address, latitude, longitude, urgency, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    
    $stmt->execute([$user_id, $title, $description, $issue_type, $address, $latitude, $longitude, $urgency]);
    $newId = $pdo->lastInsertId();
    
    // Handle image uploads if any
    $imageUrls = [];
    if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
        $uploadDir = '../uploads/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
            if ($_FILES['images']['error'][$i] === 0) {
                $filename = time() . '_' . $i . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['images']['name'][$i]);
                $destination = $uploadDir . $filename;
                
                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $destination)) {
                    $stmt = $pdo->prepare("INSERT INTO report_images (report_id, image_url) VALUES (?, ?)");
                    $stmt->execute([$newId, 'uploads/' . $filename]);
                    $imageUrls[] = 'uploads/' . $filename;
                }
            }
        }
    }
    
    sendResponse(true, 'Report submitted successfully', [
        'report_id' => $newId,
        'title' => $title,
        'status' => 'pending',
        'images' => $imageUrls,
        'submitted_at' => date('Y-m-d H:i:s')
    ]);
    
} catch(PDOException $e) {
    sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
}
?>