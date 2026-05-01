<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'worker' && $user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Get all assigned tasks for this worker
$stmt = $pdo->prepare("SELECT * FROM wildlife_reports WHERE assigned_worker_id = ? OR (assigned_worker_id IS NULL AND status = 'pending') ORDER BY FIELD(urgency, 'high', 'medium', 'low'), created_at DESC");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Tasks - WildGuard Worker</title>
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
            --danger: #E76F51;
            --light: #F8F9FA;
            --dark: #2B2D42;
            --border: #DEE2E6;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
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
            opacity: 0.12;
            z-index: -2;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 32px;
        }

        .site-header {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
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
            background: linear-gradient(135deg, var(--primary), #FF9F1C);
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

        .nav-menu a:hover {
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

        .task-table {
            width: 100%;
            border-collapse: collapse;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            overflow: hidden;
            margin-top: 30px;
            backdrop-filter: blur(5px);
        }

        .task-table th {
            background: var(--primary);
            color: white;
            padding: 16px;
            text-align: left;
        }

        .task-table td {
            padding: 16px;
            border-bottom: 1px solid var(--border);
        }

        .task-table tr:hover {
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

        .btn-outline {
            padding: 6px 16px;
            border: 2px solid var(--primary);
            border-radius: 40px;
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            transition: var(--transition);
            display: inline-block;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .site-footer {
            background: #0F2B23;
            color: #ccc;
            padding: 40px 0;
            margin-top: 60px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .task-table {
                display: block;
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo"><i class="fas fa-paw"></i> WildGuard Worker</div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="assigned.php" class="active">Assigned Tasks</a></li>
                    <li><a href="update.php">Update Task</a></li>
                    <li><a href="upload.php">Upload Evidence</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 0;">
        <h1><i class="fas fa-tasks"></i> My Assigned Field Tasks</h1>
        <p>Here are all the tasks assigned to you for wildlife conservation.</p>

        <table class="task-table">
            <thead>
                <tr><th>Task</th><th>Location</th><th>Priority</th><th>Status</th><th>Reported</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr><td colspan="6" style="text-align: center; padding: 40px;">No tasks assigned. Great job!</td></tr>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($task['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($task['address']); ?></td>
                            <td class="priority-<?php echo $task['urgency']; ?>">
                                <?php echo $task['urgency'] === 'high' ? '🔴 High' : ($task['urgency'] === 'medium' ? '🟡 Medium' : '🟢 Low'); ?>
                            </td>
                            <td><?php echo ucfirst($task['status']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($task['created_at'])); ?></td>
                            <td><a href="update.php?id=<?php echo $task['id']; ?>" class="btn-outline">Update</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <footer class="site-footer">
        <div class="container">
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