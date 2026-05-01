<?php
// api/getReports.php - Get all wildlife reports with filters
require_once 'config.php';

$pdo = getDBConnection();

// Get query parameters
$status = $_GET['status'] ?? '';
$urgency = $_GET['urgency'] ?? '';
$location = $_GET['location'] ?? '';
$worker_id = $_GET['worker_id'] ?? '';
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Build query with joins
$query = "
    SELECT 
        r.*,
        u.full_name as reporter_name,
        w.full_name as worker_name,
        (SELECT COUNT(*) FROM report_images WHERE report_id = r.id) as image_count
    FROM wildlife_reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN users w ON r.assigned_worker_id = w.id
    WHERE 1=1
";
$params = [];

if (!empty($status)) {
    $query .= " AND r.status = ?";
    $params[] = $status;
}

if (!empty($urgency)) {
    $query .= " AND r.urgency = ?";
    $params[] = $urgency;
}

if (!empty($location)) {
    $query .= " AND r.address LIKE ?";
    $params[] = "%$location%";
}

if (!empty($worker_id)) {
    $query .= " AND r.assigned_worker_id = ?";
    $params[] = $worker_id;
}

$query .= " ORDER BY FIELD(r.urgency, 'high', 'medium', 'low'), r.created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Get total count
$countQuery = "SELECT COUNT(*) as total FROM wildlife_reports r WHERE 1=1";
$countParams = [];
if (!empty($status)) {
    $countQuery .= " AND r.status = ?";
    $countParams[] = $status;
}
if (!empty($urgency)) {
    $countQuery .= " AND r.urgency = ?";
    $countParams[] = $urgency;
}
$stmt = $pdo->prepare($countQuery);
$stmt->execute($countParams);
$total = $stmt->fetch()['total'];

sendResponse(true, 'Reports fetched successfully', [
    'data' => $reports,
    'pagination' => [
        'current_page' => $page,
        'per_page' => $limit,
        'total' => (int)$total,
        'total_pages' => ceil($total / $limit)
    ]
]);
?>