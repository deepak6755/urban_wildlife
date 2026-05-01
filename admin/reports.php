<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Handle assign worker
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_worker'])) {
    $report_id = $_POST['report_id'];
    $worker_id = $_POST['worker_id'];
    $stmt = $pdo->prepare("UPDATE wildlife_reports SET assigned_worker_id = ?, status = 'assigned' WHERE id = ?");
    $stmt->execute([$worker_id, $report_id]);
    $success = "Worker assigned successfully!";
}

// Get all reports with user and worker info
$stmt = $pdo->query("
    SELECT r.*, u.full_name as reporter_name, w.full_name as worker_name
    FROM wildlife_reports r
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN users w ON r.assigned_worker_id = w.id
    ORDER BY r.created_at DESC
");
$reports = $stmt->fetchAll();

// Get workers for dropdown
$workers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'worker'")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Reports - Admin</title>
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
        .btn-outline { padding: 4px 12px; border: 2px solid var(--primary); border-radius: 40px; text-decoration: none; color: var(--primary); background: white; cursor: pointer; }
        .reports-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.95); border-radius: 20px; overflow: hidden; margin-top: 20px; }
        .reports-table th { background: var(--primary); color: white; padding: 16px; text-align: left; }
        .reports-table td { padding: 12px; border-bottom: 1px solid var(--border); }
        .reports-table tr:hover { background: var(--light); }
        .priority-high { color: var(--danger); font-weight: bold; }
        .priority-medium { color: #e9a23b; }
        .priority-low { color: var(--primary); }
        .site-footer { background: #0F2B23; color: #ccc; padding: 40px 0; margin-top: 60px; text-align: center; }
        .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        @media (max-width: 768px) { .nav-menu { display: none; } .hamburger { display: block; } .reports-table { display: block; overflow-x: auto; } }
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
                    <li><a href="workers.php">Workers</a></li>
                    <li><a href="manage-locations.php">Manage Locations</a></li>
                    <li><a href="reports.php" class="active">Reports</a></li>
                    <li><a href="analytics.php">Analytics</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 0;">
        <h1><i class="fas fa-flag-checkered"></i> All Wildlife Reports</h1>
        <p>View, manage, and assign wildlife reports to field workers.</p>

        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>

        <table class="reports-table">
            <thead>
                <tr><th>ID</th><th>Title</th><th>Location</th><th>Urgency</th><th>Status</th><th>Reported By</th><th>Assigned To</th><th>Submitted</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $report): ?>
                    <tr>
                        <td>#<?php echo $report['id']; ?></td>
                        <td><?php echo htmlspecialchars($report['title']); ?></td>
                        <td><?php echo htmlspecialchars($report['address']); ?></td>
                        <td class="priority-<?php echo $report['urgency']; ?>">
                            <?php echo $report['urgency'] === 'high' ? '🔴 High' : ($report['urgency'] === 'medium' ? '🟡 Medium' : '🟢 Low'); ?>
                        </td>
                        <td><?php echo ucfirst($report['status']); ?></td>
                        <td><?php echo htmlspecialchars($report['reporter_name'] ?? 'Anonymous'); ?></td>
                        <td><?php echo htmlspecialchars($report['worker_name'] ?? 'Unassigned'); ?></td>
                        <td><?php echo date('M d, Y', strtotime($report['created_at'])); ?></td>
                        <td>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                <select name="worker_id" required style="padding: 4px;">
                                    <option value="">Assign Worker</option>
                                    <?php foreach ($workers as $worker): ?>
                                        <option value="<?php echo $worker['id']; ?>"><?php echo htmlspecialchars($worker['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="assign_worker" class="btn-outline">Assign</button>
                            </form>
                        </td>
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