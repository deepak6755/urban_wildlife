<?php
// api/addLocation.php - Admin adds new habitat impact zone
require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, 'Method not allowed. Use POST.', null, 405);
}

// Get POST data
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    $input = $_POST;
}

// Validate required fields
$zone_name = trim($input['zone_name'] ?? '');
$acres_lost = isset($input['acres_lost']) ? (float)$input['acres_lost'] : 0;
$species_affected = trim($input['species_affected'] ?? '');
$priority_level = isset($input['priority_level']) ? (int)$input['priority_level'] : 3;

if (empty($zone_name)) {
    sendResponse(false, 'Zone name is required', null, 400);
}

if ($acres_lost <= 0) {
    sendResponse(false, 'Valid acres lost value is required', null, 400);
}

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO habitat_zones (zone_name, acres_lost, species_affected, priority_level) 
        VALUES (?, ?, ?, ?)
    ");
    
    $stmt->execute([$zone_name, $acres_lost, $species_affected, $priority_level]);
    $newId = $pdo->lastInsertId();
    
    sendResponse(true, 'Habitat zone added successfully', [
        'id' => $newId,
        'zone_name' => $zone_name,
        'acres_lost' => $acres_lost
    ]);
    
} catch(PDOException $e) {
    sendResponse(false, 'Database error: ' . $e->getMessage(), null, 500);
}
?>