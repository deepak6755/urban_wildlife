<?php
require_once '../auth/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
$success = '';
$error = '';

// Handle event registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_event'])) {
    $event_id = $_POST['event_id'] ?? 0;
    
    if ($event_id) {
        // Check if already registered
        $stmt = $pdo->prepare("SELECT * FROM event_registrations WHERE user_id = ? AND event_id = ?");
        $stmt->execute([$user['id'], $event_id]);
        
        if ($stmt->fetch()) {
            $error = 'You have already registered for this event!';
        } else {
            $stmt = $pdo->prepare("INSERT INTO event_registrations (user_id, event_id) VALUES (?, ?)");
            if ($stmt->execute([$user['id'], $event_id])) {
                // Update spots available
                $pdo->prepare("UPDATE events SET spots_available = spots_available - 1 WHERE id = ?")->execute([$event_id]);
                $success = 'Successfully registered for the event! Check your email for details.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

// Fetch all upcoming events
$stmt = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() OR event_date IS NULL ORDER BY event_date ASC");
$events = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Events - WildGuard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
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

        .events-header {
            text-align: center;
            padding: 40px 0 20px;
        }

        .events-header h1 {
            font-size: 2.5rem;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .events-header p {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .events-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }

        .event-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid rgba(45, 106, 79, 0.1);
        }

        .event-card:hover {
            transform: translateY(-8px);
        }

        .event-date {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 20px;
            text-align: center;
        }

        .event-date .day {
            font-size: 2rem;
            font-weight: 800;
        }

        .event-date .month {
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .event-content {
            padding: 24px;
        }

        .event-category {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-bottom: 12px;
        }

        .category-volunteer {
            background: #e3f5ec;
            color: var(--primary);
        }

        .category-workshop {
            background: #e3e4fa;
            color: #5e63b6;
        }

        .category-webinar {
            background: #fff3e0;
            color: #e9a23b;
        }

        .event-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 12px;
        }

        .event-location, .event-time {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .event-description {
            color: var(--gray);
            line-height: 1.6;
            margin: 15px 0;
        }

        .event-spots {
            display: inline-block;
            background: var(--light);
            padding: 5px 12px;
            border-radius: 30px;
            font-size: 0.8rem;
            margin: 10px 0;
        }

        .register-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 15px;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
        }

        .register-btn:disabled {
            background: var(--gray);
            cursor: not-allowed;
        }

        .cta-section {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary), var(--primary-light));
            border-radius: 32px;
            padding: 50px;
            text-align: center;
            color: white;
            margin: 40px 0;
        }

        .cta-section h2 {
            font-size: 1.8rem;
            margin-bottom: 15px;
        }

        .cta-btn {
            display: inline-block;
            background: white;
            color: var(--primary-dark);
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 20px;
            transition: var(--transition);
        }

        .cta-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .success-message, .error-message {
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }

        .success-message {
            background: #d4edda;
            color: #155724;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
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
        }

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .events-grid {
                grid-template-columns: 1fr;
            }
            .cta-section {
                padding: 30px 20px;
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
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="search.php">Search Impact</a></li>
                    <li><a href="report.php">Report Issue</a></li>
                    <li><a href="status.php">My Reports</a></li>
                    <li><a href="events.php" class="active">Events</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="events-header">
            <h1><i class="fas fa-calendar-alt"></i> Community Events</h1>
            <p>Join local conservation efforts, workshops, and wildlife protection initiatives</p>
        </div>

        <?php if ($success): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="events-grid">
            <?php foreach ($events as $event): ?>
                <div class="event-card">
                    <div class="event-date">
                        <?php if ($event['event_date']): ?>
                            <div class="day"><?php echo date('d', strtotime($event['event_date'])); ?></div>
                            <div class="month"><?php echo date('M Y', strtotime($event['event_date'])); ?></div>
                        <?php else: ?>
                            <div class="day">TBD</div>
                            <div class="month">Coming Soon</div>
                        <?php endif; ?>
                    </div>
                    <div class="event-content">
                        <span class="event-category category-<?php echo $event['category']; ?>">
                            <?php echo strtoupper($event['category']); ?>
                        </span>
                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                        <div class="event-time">
                            <i class="fas fa-clock"></i>
                            <span><?php echo htmlspecialchars($event['event_time']); ?></span>
                        </div>
                        <div class="event-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <span><?php echo htmlspecialchars($event['location']); ?></span>
                        </div>
                        <p class="event-description"><?php echo htmlspecialchars($event['description']); ?></p>
                        <div class="event-spots">
                            <i class="fas fa-users"></i> <?php echo $event['spots_available']; ?> spots available
                        </div>
                        <form method="POST" action="">
                            <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                            <button type="submit" name="register_event" class="register-btn" <?php echo $event['spots_available'] <= 0 ? 'disabled' : ''; ?>>
                                <i class="fas fa-ticket-alt"></i> 
                                <?php echo $event['spots_available'] > 0 ? 'Register Now' : 'Fully Booked'; ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="cta-section">
            <h2><i class="fas fa-bell"></i> Want to host an event?</h2>
            <p>Organize a community cleanup, wildlife monitoring, or educational workshop.</p>
            <a href="mailto:events@wildguard.org" class="cta-btn">
                <i class="fas fa-envelope"></i> Propose Event →
            </a>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard</div>
                <p>Protecting urban wildlife through collective action & smart mapping.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Contact Us</h4>
                <p><i class="fas fa-envelope"></i> hello@wildguard.org</p>
                <p><i class="fas fa-phone-alt"></i> +1 (800) 557-WILD</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="search.php" style="color: #ccc;">Search Impact</a></li>
                    <li><a href="report.php" style="color: #ccc;">Report Issue</a></li>
                    <li><a href="events.php" style="color: #ccc;">Events</a></li>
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