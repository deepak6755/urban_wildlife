<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'worker' && $user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Get worker statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total_tasks FROM wildlife_reports WHERE assigned_worker_id = ?");
$stmt->execute([$user['id']]);
$totalTasks = $stmt->fetch()['total_tasks'];

$stmt = $pdo->prepare("SELECT COUNT(*) as completed_tasks FROM wildlife_reports WHERE assigned_worker_id = ? AND status = 'resolved'");
$stmt->execute([$user['id']]);
$completedTasks = $stmt->fetch()['completed_tasks'];

$completion_rate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Profile - WildGuard</title>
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
            color: #2B2D42;
            transition: var(--transition);
        }

        .nav-menu a:hover {
            color: var(--primary);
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

        .profile-card {
            max-width: 600px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(5px);
            border-radius: 32px;
            padding: 40px;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, var(--primary), var(--accent2));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3.5rem;
            color: white;
        }

        .species-tag {
            display: inline-block;
            background: var(--light);
            padding: 6px 14px;
            border-radius: 30px;
            margin: 5px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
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
            .profile-card {
                margin: 20px;
                padding: 24px;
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
                    <li><a href="assigned.php">Assigned Tasks</a></li>
                    <li><a href="update.php">Update Task</a></li>
                    <li><a href="upload.php">Upload Evidence</a></li>
                    <li><a href="profile.php" class="active">Profile</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="profile-card">
            <div class="avatar">
                <i class="fas fa-user-hard-hat"></i>
            </div>
            <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
            <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?></p>
            <p><i class="fas fa-user-tag"></i> Role: <?php echo ucfirst($user['role']); ?></p>
            
            <hr style="margin: 20px 0;">
            
            <h3><i class="fas fa-certificate"></i> Skills & Certification</h3>
            <div style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin: 15px 0;">
                <span class="species-tag">🌿 Wildlife Rescue</span>
                <span class="species-tag">🗺️ GPS Tracking</span>
                <span class="species-tag">📸 Field Documentation</span>
                <span class="species-tag">🚑 First Aid Certified</span>
                <span class="species-tag">🔬 Species Identification</span>
            </div>
            
            <hr style="margin: 20px 0;">
            
            <h3><i class="fas fa-chart-line"></i> Performance Stats</h3>
            <p>✅ Tasks Completed: <strong><?php echo $completedTasks; ?></strong></p>
            <p>📋 Total Assigned: <strong><?php echo $totalTasks; ?></strong></p>
            <p>⭐ Completion Rate: <strong><?php echo $completion_rate; ?>%</strong></p>
            <div style="background: var(--light); border-radius: 10px; height: 10px; margin: 10px 0;">
                <div style="width: <?php echo $completion_rate; ?>%; background: var(--primary); height: 10px; border-radius: 10px;"></div>
            </div>
            
            <button class="btn-primary" onclick="alert('Edit profile feature coming soon!')">
                <i class="fas fa-edit"></i> Edit Profile
            </button>
        </div>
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