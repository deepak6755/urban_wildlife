<?php
require_once '../auth/db.php';

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
$reportsCount = getUserReportsCount($pdo, $user['id']);
$resolvedCount = getUserResolvedReportsCount($pdo, $user['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - WildGuard</title>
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
            --danger: #EF476F;
            --light: #F8F9FA;
            --dark: #2B2D42;
            --gray: #6C757D;
            --border: #DEE2E6;
            --shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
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
        
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(45, 106, 79, 0.05), rgba(27, 67, 50, 0.08));
            z-index: -1;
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
            font-size: 1.8rem;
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
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin: 40px 0;
        }
        
        .dashboard-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            padding: 28px;
            border-radius: 24px;
            box-shadow: var(--shadow);
            transition: transform 0.2s;
            text-decoration: none;
            color: inherit;
            border: 1px solid rgba(45, 106, 79, 0.1);
        }
        
        .dashboard-card:hover {
            transform: translateY(-5px);
            background: white;
        }
        
        .dashboard-card i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 16px;
        }
        
        .stats-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 24px;
            padding: 30px;
            margin-top: 20px;
            border: 1px solid rgba(45, 106, 79, 0.1);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--primary-dark);
        }
        
        .stat-item {
            display: flex;
            gap: 40px;
            flex-wrap: wrap;
            margin-top: 20px;
        }
        
        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding-top: 50px;
            margin-top: 60px;
            border-top: 1px solid rgba(64, 145, 108, 0.3);
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-logo {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--accent), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }
        
        .social-links {
            display: flex;
            gap: 16px;
            margin-top: 20px;
        }
        
        .social-links a {
            color: #ccc;
            font-size: 1.4rem;
            transition: var(--transition);
        }
        
        .social-links a:hover {
            color: var(--accent);
        }
        
        .footer-bottom {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #2c4a3a;
            font-size: 0.85rem;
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
        
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
        }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo">
                <i class="fas fa-paw"></i> 
                <span>WildGuard</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php" class="active">Dashboard</a></li>
                    <li><a href="search.php">Search Impact</a></li>
                    <li><a href="report.php">Report Issue</a></li>
                    <li><a href="status.php">My Reports</a></li>
                    <li><a href="events.php">Events</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 20px;">
        <h1>Welcome, <?php echo htmlspecialchars($user['full_name']); ?>! 🌿</h1>
        <p>Track your impact and help protect urban wildlife.</p>

        <div class="dashboard-grid">
            <a href="search.php" class="dashboard-card">
                <i class="fas fa-map-pin"></i>
                <h3>Location-Based Search</h3>
                <p>Find wildlife impact near any address</p>
            </a>
            <a href="report.php" class="dashboard-card">
                <i class="fas fa-pen-alt"></i>
                <h3>Report an Issue</h3>
                <p>Submit photos and location of wildlife concerns</p>
            </a>
            <a href="status.php" class="dashboard-card">
                <i class="fas fa-clipboard-list"></i>
                <h3>My Reports</h3>
                <p>Track status of your submitted reports</p>
            </a>
            <a href="events.php" class="dashboard-card">
                <i class="fas fa-calendar-alt"></i>
                <h3>Community Events</h3>
                <p>Join local conservation efforts</p>
            </a>
        </div>

        <div class="stats-container">
            <h3>📊 Your Impact Stats</h3>
            <div class="stat-item">
                <div><span class="stat-number"><?php echo $reportsCount; ?></span><br>Reports Submitted</div>
                <div><span class="stat-number"><?php echo $resolvedCount; ?></span><br>Issues Resolved</div>
                <div><span class="stat-number"><?php echo $resolvedCount > 0 ? '⭐' : '🌱'; ?></span><br>Eco-Badges Earned</div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard</div>
                <p>Protecting urban wildlife through collective action.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Contact</h4>
                <p>hello@wildguard.org</p>
                <p>+1 (800) 557-WILD</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="../impact-map.php" style="color: #ccc;">Impact Map</a></li>
                    <li><a href="report.php" style="color: #ccc;">Report Issue</a></li>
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