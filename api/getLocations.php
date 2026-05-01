<?php
// api/getLocations.php - Get all habitat zones with search/filter
require_once 'config.php';

$pdo = getDBConnection();

// Get query parameters
$search = $_GET['search'] ?? '';
$priority = $_GET['priority'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build query
$query = "SELECT * FROM habitat_zones WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (zone_name LIKE ? OR species_affected LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($priority)) {
    $query .= " AND priority_level = ?";
    $params[] = $priority;
}

$query .= " ORDER BY priority_level ASC, acres_lost DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$zones = $stmt->fetchAll();

// Get total count for pagination
$countQuery = "SELECT COUNT(*) as total FROM habitat_zones WHERE 1=1";
$countParams = [];
if (!empty($search)) {
    $countQuery .= " AND (zone_name LIKE ? OR species_affected LIKE ?)";
    $countParams[] = "%$search%";
    $countParams[] = "%$search%";
}
if (!empty($priority)) {
    $countQuery .= " AND priority_level = ?";
    $countParams[] = $priority;
}
$stmt = $pdo->prepare($countQuery);
$stmt->execute($countParams);
$total = $stmt->fetch()['total'];

sendResponse(true, 'Locations fetched successfully', [
    'data' => $zones,
    'pagination' => [
        'current_page' => $page,
        'per_page' => $limit,
        'total' => (int)$total,
        'total_pages' => ceil($total / $limit)
    ]
]);
?>