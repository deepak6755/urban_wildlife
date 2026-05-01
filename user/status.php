<?php
require_once '../auth/db.php';

// Helper function to get user reports
function getUserReports($pdo, $user_id) {
    $stmt = $pdo->prepare("SELECT * FROM wildlife_reports WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
$reports = getUserReports($pdo, $user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Reports Status - WildGuard</title>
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
            --dark: #2B2D42;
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
        .logo { font-size: 1.8rem; font-weight: 800; background: linear-gradient(135deg, var(--primary), #FF9F1C); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .logo i { background: linear-gradient(135deg, #FFD166, #FF9F1C); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .nav-menu { display: flex; gap: 28px; list-style: none; }
        .nav-menu a { text-decoration: none; font-weight: 500; color: var(--dark); transition: var(--transition); }
        .nav-menu a:hover { color: var(--primary); border-bottom: 2px solid #FFD166; }
        .hamburger { display: none; font-size: 1.8rem; cursor: pointer; }
        .status-container { max-width: 1000px; margin: 40px auto; padding: 0 20px; }
        .report-item { background: white; border-radius: 20px; margin-bottom: 20px; overflow: hidden; box-shadow: var(--shadow); }
        .report-header { padding: 20px; background: var(--light); border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; flex-wrap: wrap; }
        .status-badge { padding: 4px 12px; border-radius: 40px; font-size: 0.85rem; font-weight: 600; }
        .status-pending { background: #fff3e0; color: #e9a23b; }
        .status-assigned { background: #e3f5ec; color: var(--primary); }
        .status-resolved { background: #d4edda; color: #155724; }
        .priority-high { color: var(--danger); font-weight: bold; }
        .priority-medium { color: #e9a23b; }
        .priority-low { color: var(--primary); }
        .site-footer { background: #0F2B23; color: #ccc; padding: 40px 0; margin-top: 60px; text-align: center; }
        .btn-logout { background: var(--danger); color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; }
        @media (max-width: 768px) { .nav-menu { display: none; } .hamburger { display: block; } }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo"><i class="fas fa-paw"></i> WildGuard</div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="search.php">Search Impact</a></li>
                    <li><a href="report.php">Report Issue</a></li>
                    <li><a href="status.php" class="active">My Reports</a></li>
                    <li><a href="events.php">Events</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="status-container">
        <h1><i class="fas fa-clipboard-list"></i> My Report Status</h1>
        <p>Track the progress of your submitted wildlife reports</p>
        
        <div id="reportsList">
            <?php if (empty($reports)): ?>
                <div style="text-align: center; padding: 60px;">
                    <i class="fas fa-folder-open" style="font-size: 3rem; color: var(--gray);"></i>
                    <p>No reports found. <a href="report.php">Submit a report →</a></p>
                </div>
            <?php else: ?>
                <?php foreach ($reports as $report): ?>
                    <div class="report-item">
                        <div class="report-header">
                            <div>
                                <strong style="font-size: 1.1rem;">🐾 <?php echo htmlspecialchars($report['title']); ?></strong><br>
                                <small><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($report['address']); ?></small>
                            </div>
                            <div>
                                <span class="status-badge status-<?php echo $report['status']; ?>">
                                    <?php echo ucfirst($report['status']); ?>
                                </span>
                                <span class="priority-<?php echo $report['urgency']; ?>" style="margin-left: 10px;">
                                    <?php echo $report['urgency'] === 'high' ? '🔴 High' : ($report['urgency'] === 'medium' ? '🟡 Medium' : '🟢 Low'); ?>
                                </span>
                            </div>
                        </div>
                        <div style="padding: 20px;">
                            <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                            <small><i class="far fa-calendar-alt"></i> Submitted: <?php echo date('M d, Y g:i A', strtotime($report['created_at'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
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