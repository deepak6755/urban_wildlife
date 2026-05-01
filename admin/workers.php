<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Get all workers with their task completion stats
$stmt = $pdo->query("
    SELECT u.*, 
           COUNT(r.id) as total_tasks,
           SUM(CASE WHEN r.status = 'resolved' THEN 1 ELSE 0 END) as completed_tasks
    FROM users u
    LEFT JOIN wildlife_reports r ON r.assigned_worker_id = u.id
    WHERE u.role = 'worker'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
$workers = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Workers - Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        :root {
            --primary: #2D6A4F;
            --primary-light: #40916C;
            --primary-dark: #1B4332;
            --accent: #FFD166;
            --danger: #E76F51;
            --light: #F8F9FA;
            --border: #DEE2E6;
            --shadow: 0 10px 30px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }
        body { font-family: 'Inter', sans-serif; background: #F8F9FA; position: relative; }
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
            opacity: 0.12;
            z-index: -2;
        }
        .container { max-width: 1280px; margin: 0 auto; padding: 0 32px; }
        .site-header {
            background: rgba(255,255,255,0.96);
            backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .nav-container { display: flex; justify-content: space-between; align-items: center; padding: 18px 32px; }
        .logo { font-size: 1.6rem; font-weight: 800; background: linear-gradient(135deg, var(--primary), #FF9F1C); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .nav-menu { display: flex; gap: 28px; list-style: none; }
        .nav-menu a { text-decoration: none; font-weight: 500; color: #2B2D42; transition: var(--transition); }
        .nav-menu a:hover { color: var(--primary); }
        .hamburger { display: none; font-size: 1.8rem; cursor: pointer; }
        .btn-logout { background: var(--danger); color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; }
        .btn-primary { background: var(--primary); color: white; padding: 10px 20px; border: none; border-radius: 40px; cursor: pointer; }
        .btn-outline { padding: 4px 12px; border: 2px solid var(--primary); border-radius: 40px; text-decoration: none; color: var(--primary); background: white; cursor: pointer; }
        .worker-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.95); border-radius: 20px; overflow: hidden; margin-top: 20px; }
        .worker-table th { background: var(--primary); color: white; padding: 16px; text-align: left; }
        .worker-table td { padding: 12px; border-bottom: 1px solid var(--border); }
        .worker-table tr:hover { background: var(--light); }
        .completion-bar { background: var(--light); border-radius: 10px; height: 8px; width: 100px; overflow: hidden; }
        .completion-fill { background: var(--primary); height: 100%; border-radius: 10px; }
        .site-footer { background: #0F2B23; color: #ccc; padding: 40px 0; margin-top: 60px; text-align: center; }
        @media (max-width: 768px) { .nav-menu { display: none; } .hamburger { display: block; } .worker-table { display: block; overflow-x: auto; } }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo"><i class="fas fa-paw"></i> WildGuard Admin</div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="workers.php" class="active">Workers</a></li>
                    <li><a href="manage-locations.php">Manage Locations</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="analytics.php">Analytics</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 0;">
        <h1><i class="fas fa-hard-hat"></i> Field Workers Management</h1>
        <p>Manage conservation workers, track their performance, and assign tasks.</p>

        <button class="btn-primary" style="margin: 20px 0;" onclick="alert('Assign new worker - Select user to promote to worker role')">
            <i class="fas fa-plus"></i> Assign New Worker
        </button>

        <table class="worker-table">
            <thead>
                <tr><th>Name</th><th>Email</th><th>Region</th><th>Tasks Completed</th><th>Completion Rate</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($workers as $worker): 
                    $completion_rate = $worker['total_tasks'] > 0 ? round(($worker['completed_tasks'] / $worker['total_tasks']) * 100) : 0;
                ?>
                    <tr>
                        <td><?php echo htmlspecialchars($worker['full_name']); ?></td>
                        <td><?php echo htmlspecialchars($worker['email']); ?></td>
                        <td><span class="species-tag">Field Staff</span></td>
                        <td><?php echo $worker['completed_tasks']; ?> / <?php echo $worker['total_tasks']; ?></td>
                        <td>
                            <div class="completion-bar">
                                <div class="completion-fill" style="width: <?php echo $completion_rate; ?>%"></div>
                            </div>
                            <small><?php echo $completion_rate; ?>%</small>
                        </td>
                        <td><span style="color: var(--primary);">● Active</span></td>
                        <td><button class="btn-outline" onclick="alert('Assign task to <?php echo $worker['full_name']; ?>')">Assign Task</button></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <footer class="site-footer">
        <div class="container"><p>&copy; 2026 WildGuard — Urban Wildlife Intelligence</p></div>
    </footer>

    <script>
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        if(hamburger) {
            hamburger.addEventListener('click', () => {
                if(navMenu.style.display === 'flex') navMenu.style.display = 'none';
                else {
                    navMenu.style.display = 'flex';
                    navMenu.style.flexDirection = 'column';
                    navMenu.style.position = 'absolute';
                    navMenu.style.top = '70px';
                    navMenu.style.left = '0';
                    navMenu.style.width = '100%';
                    navMenu.style.backgroundColor = 'white';
                    navMenu.style.padding = '20px';
                    navMenu.style.zIndex = '999';
                }
            });
        }
    </script>
</body>
</html>