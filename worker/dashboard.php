<?php
require_once '../auth/db.php';

// Check if user is logged in and is a worker
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'worker' && $user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Get worker statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM wildlife_reports WHERE assigned_worker_id = ? AND status = 'pending'");
$stmt->execute([$user['id']]);
$pending = $stmt->fetch()['pending'];

$stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM wildlife_reports WHERE assigned_worker_id = ? AND status = 'resolved' AND MONTH(updated_at) = MONTH(CURRENT_DATE())");
$stmt->execute([$user['id']]);
$completed = $stmt->fetch()['completed'];

$stmt = $pdo->prepare("SELECT COUNT(*) as active_zones FROM habitat_zones WHERE priority_level <= 2");
$stmt->execute();
$activeZones = $stmt->fetch()['active_zones'];

// Get assigned tasks
$stmt = $pdo->prepare("SELECT * FROM wildlife_reports WHERE assigned_worker_id = ? OR (assigned_worker_id IS NULL AND status = 'pending') ORDER BY FIELD(urgency, 'high', 'medium', 'low'), created_at DESC LIMIT 10");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard - WildGuard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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
            --success: #06D6A0;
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
            min-height: 100vh;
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
            background-position: center;
            background-attachment: fixed;
            opacity: 0.12;
            z-index: -2;
            pointer-events: none;
        }

        .container {
            max-width: 1280px;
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

        .logo i {
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-right: 8px;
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
            padding-bottom: 4px;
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
            transition: var(--transition);
        }

        .btn-logout:hover {
            background: #d32f2f;
            transform: translateY(-2px);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin: 30px 0;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            padding: 28px;
            border-radius: 24px;
            text-align: center;
            box-shadow: var(--shadow);
            border: 1px solid rgba(45, 106, 79, 0.1);
            transition: var(--transition);
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 12px;
        }

        .stat-card h2 {
            font-size: 2.5rem;
            color: var(--primary-dark);
        }

        .task-list {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 24px;
            overflow: hidden;
            margin-top: 20px;
            border: 1px solid rgba(45, 106, 79, 0.1);
        }

        .task-row {
            padding: 20px 24px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            transition: var(--transition);
        }

        .task-row:hover {
            background: var(--light);
        }

        .priority-high {
            color: var(--danger);
            font-weight: bold;
        }

        .priority-medium {
            color: #e9a23b;
            font-weight: bold;
        }

        .priority-low {
            color: var(--primary);
            font-weight: bold;
        }

        .btn-outline {
            display: inline-block;
            padding: 8px 20px;
            border: 2px solid var(--primary);
            border-radius: 40px;
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            transition: var(--transition);
            background: white;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding: 50px 0 20px;
            margin-top: 60px;
            border-top: 1px solid rgba(64, 145, 108, 0.3);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }

        .footer-bottom {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #2c4a3a;
        }

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .task-row {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo">
                <i class="fas fa-paw"></i> 
                <span>WildGuard Worker</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="assigned.php">Assigned Tasks</a></li>
                    <li><a href="update.php">Update Task</a></li>
                    <li><a href="upload.php">Upload Evidence</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 20px;">
        <h1><i class="fas fa-hard-hat"></i> Worker Dashboard</h1>
        <p>Welcome back, <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>! Here are your field tasks.</p>

        <div class="stats-grid">
            <div class="stat-card">
                <i class="fas fa-tasks"></i>
                <h2><?php echo $pending; ?></h2>
                <p>Pending Tasks</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-check-circle"></i>
                <h2><?php echo $completed; ?></h2>
                <p>Completed This Month</p>
            </div>
            <div class="stat-card">
                <i class="fas fa-map-marked-alt"></i>
                <h2><?php echo $activeZones; ?></h2>
                <p>Active Zones</p>
            </div>
        </div>

        <h3><i class="fas fa-clipboard-list"></i> Assigned Tasks</h3>
        <div class="task-list">
            <?php if (empty($tasks)): ?>
                <div style="padding: 40px; text-align: center; color: var(--gray);">
                    <i class="fas fa-check-circle" style="font-size: 3rem;"></i>
                    <p>No pending tasks! Great job!</p>
                </div>
            <?php else: ?>
                <?php foreach ($tasks as $task): ?>
                    <div class="task-row">
                        <div>
                            <strong><?php echo htmlspecialchars($task['title']); ?></strong><br>
                            <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($task['address']); ?></small>
                        </div>
                        <div>
                            <span class="priority-<?php echo $task['urgency']; ?>">
                                <?php echo $task['urgency'] === 'high' ? '🔴 HIGH' : ($task['urgency'] === 'medium' ? '🟡 MEDIUM' : '🟢 LOW'); ?>
                            </span>
                            <span style="margin-left: 15px;">
                                <?php 
                                $status_icons = [
                                    'pending' => '⏳ Pending',
                                    'assigned' => '📌 Assigned',
                                    'in_progress' => '🔄 In Progress',
                                    'resolved' => '✅ Completed'
                                ];
                                echo $status_icons[$task['status']] ?? ucfirst($task['status']);
                                ?>
                            </span>
                        </div>
                        <div>
                            <a href="update.php?id=<?php echo $task['id']; ?>" class="btn-outline">Update</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard Worker</div>
                <p>Protecting urban wildlife through field action.</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="dashboard.php" style="color: #ccc;">Dashboard</a></li>
                    <li><a href="assigned.php" style="color: #ccc;">Assigned Tasks</a></li>
                    <li><a href="profile.php" style="color: #ccc;">Profile</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 WildGuard — Urban Wildlife Intelligence. All rights reserved.</p>
        </div>
    </footer>

    <script>
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        if(hamburger) {
            hamburger.addEventListener('click', () => {
                if(navMenu.style.display === 'flex') {
                    navMenu.style.display = 'none';
                } else {
                    navMenu.style.display = 'flex';
                    navMenu.style.flexDirection = 'column';
                    navMenu.style.position = 'absolute';
                    navMenu.style.top = '70px';
                    navMenu.style.left = '0';
                    navMenu.style.width = '100%';
                    navMenu.style.backgroundColor = 'white';
                    navMenu.style.padding = '20px';
                    navMenu.style.boxShadow = 'var(--shadow)';
                    navMenu.style.zIndex = '999';
                }
            });
        }
    </script>
</body>
</html>