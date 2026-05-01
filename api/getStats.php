<?php
// api/getStats.php - Get all dashboard statistics for admin
require_once 'config.php';

$pdo = getDBConnection();

// Get all statistics in one query
$stats = [];

// Total users
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$stats['total_users'] = (int)$stmt->fetch()['count'];

// Total reports
$stmt = $pdo->query("SELECT COUNT(*) as count FROM wildlife_reports");
$stats['total_reports'] = (int)$stmt->fetch()['count'];

// Resolved reports
$stmt = $pdo->query("SELECT COUNT(*) as count FROM wildlife_reports WHERE status = 'resolved'");
$stats['resolved_reports'] = (int)$stmt->fetch()['count'];

// Active workers
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'worker'");
$stats['active_workers'] = (int)$stmt->fetch()['count'];

// Reports by urgency
$stmt = $pdo->query("SELECT urgency, COUNT(*) as count FROM wildlife_reports GROUP BY urgency");
$stats['reports_by_urgency'] = $stmt->fetchAll();

// Reports by status
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM wildlife_reports GROUP BY status");
$stats['reports_by_status'] = $stmt->fetchAll();

// Monthly trend (last 6 months)
$stmt = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as count 
    FROM wildlife_reports 
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY MONTH(created_at)
    ORDER BY created_at ASC
");
$stats['monthly_trend'] = $stmt->fetchAll();

// Habitat zones summary
$stmt = $pdo->query("SELECT COUNT(*) as count, SUM(acres_lost) as total_acres FROM habitat_zones");
$habitat = $stmt->fetch();
$stats['habitat_zones'] = (int)$habitat['count'];
$stats['total_acres_lost'] = (float)$habitat['total_acres'];

sendResponse(true, 'Statistics fetched successfully', $stats);
?>