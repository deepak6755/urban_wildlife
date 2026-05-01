<?php
require_once '../auth/db.php';

// Check if user is logged in and is admin
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Get statistics from database (REAL DATA ONLY)
$stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM wildlife_reports");
$totalReports = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM wildlife_reports WHERE status = 'resolved'");
$resolvedReports = $stmt->fetch()['total'];

$stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'worker'");
$activeWorkers = $stmt->fetch()['total'];

// Get chart data (REAL DATA ONLY)
$stmt = $pdo->query("SELECT DATE_FORMAT(created_at, '%b') as month, COUNT(*) as count 
                     FROM wildlife_reports 
                     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     GROUP BY MONTH(created_at) 
                     ORDER BY created_at ASC");
$trendData = $stmt->fetchAll();

$stmt = $pdo->query("SELECT urgency, COUNT(*) as count FROM wildlife_reports GROUP BY urgency");
$urgencyData = $stmt->fetchAll();

$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM wildlife_reports GROUP BY status");
$statusData = $stmt->fetchAll();

// Prepare data for charts (will be empty if no data exists)
$trendMonths = array_map(function($row) { return $row['month']; }, $trendData);
$trendCounts = array_map(function($row) { return $row['count']; }, $trendData);

$urgencyLabels = array_map(function($row) { return ucfirst($row['urgency']); }, $urgencyData);
$urgencyCounts = array_map(function($row) { return $row['count']; }, $urgencyData);

$statusLabels = array_map(function($row) { return ucfirst($row['status']); }, $statusData);
$statusCounts = array_map(function($row) { return $row['count']; }, $statusData);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - WildGuard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #2D6A4F;
            --primary-light: #40916C;
            --primary-dark: #1B4332;
            --accent: #FFD166;
            --accent2: #FF9F1C;
            --danger: #E76F51;
            --light: #F8F9FA;
            --dark: #2B2D42;
            --gray: #6C757D;
            --border: #DEE2E6;
            --shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F8F9FA;
            position: relative;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.pexels.com/photos/957024/forest-trees-perspective-bright-957024.jpeg?auto=compress&cs=tinysrgb&w=1920&h=1080&fit=crop');
            background-size: cover;
            background-attachment: fixed;
            opacity: 0.1;
            z-index: -2;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 32px;
        }

        .site-header {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 32px;
        }

        .logo {
            font-size: 1.6rem;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .nav-menu {
            display: flex;
            gap: 28px;
            list-style: none;
        }

        .nav-menu a {
            text-decoration: none;
            font-weight: 500;
            color: var(--dark);
            transition: var(--transition);
        }

        .nav-menu a:hover, .nav-menu a.active {
            color: var(--primary);
            border-bottom: 2px solid var(--accent);
        }

        .hamburger {
            display: none;
            font-size: 1.8rem;
            cursor: pointer;
        }

        .btn-logout {
            background: var(--danger);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
        }

        .admin-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin: 30px 0;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            padding: 24px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            color: var(--primary);
        }

        .stat-card h2 {
            font-size: 2.2rem;
            color: var(--primary-dark);
            margin: 10px 0;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            padding: 24px;
            border-radius: 20px;
            margin-top: 30px;
        }

        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding: 40px 0;
            margin-top: 60px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .nav-menu { display: none; }
            .hamburger { display: block; }
            .admin-stats { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo"><i class="fas fa-paw"></i> WildGuard Admin</div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="workers.php">Workers</a></li>
                    <li><a href="manage-locations.php">Manage Locations</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="analytics.php">Analytics</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 20px;">
        <h1><i class="fas fa-chart-line"></i> Admin Dashboard</h1>
        <p>Platform overview and key metrics</p>

        <div class="admin-stats">
            <div class="stat-card">
                <i class="fas fa-users"></i>
                <h2><?php echo $totalUsers; ?></h2>
                <p>Total Users</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-flag-checkered"></i>
                <h2><?php echo $totalReports; ?></h2>
                <p>Total Reports</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <h2><?php echo $resolvedReports; ?></h2>
                <p>Resolved Reports</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-hard-hat"></i>
                <h2><?php echo $activeWorkers; ?></h2>
                <p>Active Workers</p>
            </div>
        </div>

        <div class="chart-container">
            <h3>📊 Reports Trend (Last 6 Months)</h3>
            <canvas id="trendChart" height="100"></canvas>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px;">
            <div class="chart-container">
                <h3>⚠️ Reports by Urgency</h3>
                <canvas id="urgencyChart" height="200"></canvas>
            </div>
            <div class="chart-container">
                <h3>📋 Reports by Status</h3>
                <canvas id="statusChart" height="200"></canvas>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; 2026 WildGuard — Urban Wildlife Intelligence. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Trend Chart Data (REAL DATA from database - will be empty if no reports exist)
        const trendMonths = <?php echo json_encode($trendMonths); ?>;
        const trendCounts = <?php echo json_encode($trendCounts); ?>;

        // Urgency Data (REAL DATA from database)
        const urgencyLabels = <?php echo json_encode($urgencyLabels); ?>;
        const urgencyCounts = <?php echo json_encode($urgencyCounts); ?>;

        // Status Data (REAL DATA from database)
        const statusLabels = <?php echo json_encode($statusLabels); ?>;
        const statusCounts = <?php echo json_encode($statusCounts); ?>;

        // Only create charts if data exists, otherwise show message
        if (trendMonths.length > 0) {
            new Chart(document.getElementById('trendChart'), {
                type: 'line',
                data: { 
                    labels: trendMonths, 
                    datasets: [{ 
                        label: 'Reports', 
                        data: trendCounts, 
                        borderColor: '#2D6A4F', 
                        tension: 0.4, 
                        fill: true,
                        backgroundColor: 'rgba(45, 106, 79, 0.1)'
                    }] 
                }
            });
        } else {
            document.getElementById('trendChart').style.display = 'none';
            document.getElementById('trendChart').insertAdjacentHTML('afterend', '<div style="text-align:center; padding:40px;">📊 No report data available yet. Submit reports to see trends.</div>');
        }
        
        if (urgencyLabels.length > 0) {
            new Chart(document.getElementById('urgencyChart'), {
                type: 'doughnut',
                data: { 
                    labels: urgencyLabels, 
                    datasets: [{ 
                        data: urgencyCounts, 
                        backgroundColor: ['#E76F51', '#E9C46A', '#2D6A4F'] 
                    }] 
                }
            });
        } else {
            document.getElementById('urgencyChart').style.display = 'none';
            document.getElementById('urgencyChart').insertAdjacentHTML('afterend', '<div style="text-align:center; padding:40px;">⚠️ No urgency data available.</div>');
        }
        
        if (statusLabels.length > 0) {
            new Chart(document.getElementById('statusChart'), {
                type: 'bar',
                data: { 
                    labels: statusLabels, 
                    datasets: [{ 
                        label: 'Reports', 
                        data: statusCounts, 
                        backgroundColor: '#40916C' 
                    }] 
                }
            });
        } else {
            document.getElementById('statusChart').style.display = 'none';
            document.getElementById('statusChart').insertAdjacentHTML('afterend', '<div style="text-align:center; padding:40px;">📋 No status data available.</div>');
        }
    </script>
</body>
</html>
