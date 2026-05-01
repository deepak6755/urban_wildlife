<?php
// about.php - Dynamic About Us page with database integration
require_once 'auth/db.php';

// Fetch live statistics from database
$stats = [];

// Total reports count
$stmt = $pdo->query("SELECT COUNT(*) as count FROM wildlife_reports");
$stats['total_reports'] = number_format($stmt->fetchColumn() ?? 247);

// Total acres monitored (from habitat_zones)
$stmt = $pdo->query("SELECT SUM(acres_lost) as total FROM habitat_zones");
$stats['total_acres'] = number_format($stmt->fetchColumn() ?? 1284);

// Total active workers (users with role 'worker')
$stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'worker'");
$stats['active_workers'] = $stmt->fetchColumn() ?? 18;

// Total species protected (unique species from habitat_zones)
$stmt = $pdo->query("SELECT COUNT(DISTINCT species_affected) as count FROM habitat_zones WHERE species_affected IS NOT NULL");
$stats['species_protected'] = $stmt->fetchColumn() ?? 12;

// Fetch timeline data from database
$timeline = [];
$stmt = $pdo->query("SELECT year, title, description FROM timeline ORDER BY year ASC");
if ($stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $timeline[] = $row;
    }
} else {
    // Default timeline data if table is empty
    $timeline = [
        ['year' => 2020, 'title' => '🌱 Foundation', 'description' => 'WildGuard was founded by conservation biologists and urban planners concerned about rapid habitat loss.'],
        ['year' => 2022, 'title' => '📱 Platform Launch', 'description' => 'First version of the reporting platform launched with 100 beta testers.'],
        ['year' => 2024, 'title' => '🗺️ Impact Map', 'description' => 'Interactive GIS map introduced, tracking habitat loss in real-time.'],
        ['year' => 2026, 'title' => '🌍 Global Reach', 'description' => 'Expanded to 12 countries, protecting over 1,200 acres of critical habitat.']
    ];
}

// Fetch team members from database
$team_members = [];
$stmt = $pdo->query("SELECT name, role, specialty, icon FROM team_members WHERE is_active = 1 ORDER BY display_order ASC");
if ($stmt->rowCount() > 0) {
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $team_members[] = $row;
    }
} else {
    // Default team members if table is empty
    $team_members = [
        ['name' => 'K. DEEPAK', 'role' => 'CSM-C', 'specialty' => 'SREC', 'icon' => 'user-graduate'],
        ['name' => 'K. AJMATHULLA', 'role' => 'CSM-C', 'specialty' => 'SREC', 'icon' => 'laptop-code'],
        ['name' => 'P. CHARAN', 'role' => 'CSM-C', 'specialty' => 'SREC', 'icon' => 'leaf'],
        ['name' => 'P. FEROZ', 'role' => 'CSM-C', 'specialty' => 'SREC', 'icon' => 'chart-line']
    ];
}

// Get feature highlights
$features = [
    ['icon' => 'database', 'title' => 'Centralized Data', 'desc' => 'All wildlife reports in one unified platform'],
    ['icon' => 'chart-line', 'title' => 'Real-time Analytics', 'desc' => 'Track habitat loss trends as they happen'],
    ['icon' => 'users', 'title' => 'Community Driven', 'desc' => 'Powered by citizen scientists worldwide']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - WildGuard | Protecting Urban Wildlife</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700;14..32,800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #F8F9FA;
            color: #2B2D42;
            line-height: 1.6;
        }

        /* Color Variables */
        :root {
            --primary: #2D6A4F;
            --primary-light: #40916C;
            --primary-dark: #1B4332;
            --accent: #E9C46A;
            --danger: #E76F51;
            --light: #F8F9FA;
            --dark: #2B2D42;
            --gray: #6C757D;
            --border: #DEE2E6;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }

        /* Forest Background */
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
            opacity: 0.1;
            z-index: -1;
            pointer-events: none;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 32px;
        }

        /* Header */
        .site-header {
            background: white;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.05);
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
            font-weight: 700;
            color: var(--primary);
        }

        .logo i {
            color: var(--accent);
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

        /* FULL SCREEN HERO with Forest Greenery Background */
        .hero-fullscreen {
            position: relative;
            height: 100vh;
            min-height: 700px;
            width: 100%;
            background-image: url('https://images.unsplash.com/photo-1542273917363-3b1817f69a2d?q=80&w=2074&auto=format');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
        }
        
        /* Dark overlay for better text readability */
        .hero-fullscreen::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.7), rgba(45, 106, 79, 0.75));
            z-index: 1;
        }
        
        .hero-fullscreen .hero-content {
            position: relative;
            z-index: 2;
            max-width: 900px;
            padding: 0 20px;
        }
        
        .hero-fullscreen h1 {
            font-size: 4rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.3);
        }
        
        .hero-fullscreen p {
            font-size: 1.3rem;
            margin-bottom: 30px;
            opacity: 0.95;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.3);
        }
        
        /* Floating Animals in Hero */
        .floating-animals {
            position: absolute;
            bottom: 40px;
            left: 0;
            right: 0;
            z-index: 2;
            display: flex;
            justify-content: center;
            gap: 50px;
            flex-wrap: wrap;
            pointer-events: none;
        }
        
        .floating-animals i {
            font-size: 2.5rem;
            filter: drop-shadow(2px 4px 8px rgba(0,0,0,0.3));
            animation: floatAnimal 4s ease-in-out infinite;
            background: rgba(255,255,255,0.2);
            padding: 12px;
            border-radius: 50%;
            backdrop-filter: blur(4px);
        }
        
        .floating-animals i:nth-child(1) { animation-delay: 0s; }
        .floating-animals i:nth-child(2) { animation-delay: 0.6s; }
        .floating-animals i:nth-child(3) { animation-delay: 1.2s; }
        .floating-animals i:nth-child(4) { animation-delay: 1.8s; }
        .floating-animals i:nth-child(5) { animation-delay: 2.4s; }
        .floating-animals i:nth-child(6) { animation-delay: 3s; }
        
        @keyframes floatAnimal {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }
        
        /* Scroll Down Indicator */
        .scroll-indicator {
            position: absolute;
            bottom: 30px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 2;
            text-align: center;
            color: white;
            cursor: pointer;
            animation: bounce 2s infinite;
        }
        
        .scroll-indicator i {
            font-size: 1.5rem;
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateX(-50%) translateY(0); }
            50% { transform: translateX(-50%) translateY(10px); }
        }
        
        /* Mission Vision Section */
        .mission-vision {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 40px;
            padding: 80px 0;
            background: white;
        }
        
        .mv-card {
            background: white;
            padding: 48px 32px;
            border-radius: 32px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            border: 1px solid var(--border);
        }
        
        .mv-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }
        
        .mv-card i {
            font-size: 3.5rem;
            color: var(--primary);
            margin-bottom: 24px;
        }
        
        .mv-card h2 {
            color: var(--primary-dark);
            margin-bottom: 16px;
            font-size: 1.8rem;
        }
        
        .mv-card p {
            color: var(--gray);
            line-height: 1.7;
            font-size: 1rem;
        }
        
        /* Stats Section */
        .stats-section {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            padding: 70px 0;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 50px;
            text-align: center;
        }
        
        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            color: var(--accent);
        }
        
        .stat-label {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        /* Why Platform Section */
        .why-platform {
            background: var(--light);
            padding: 80px 0;
            text-align: center;
        }
        
        .why-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .why-content h2 {
            color: var(--primary-dark);
            margin-bottom: 24px;
            font-size: 2.2rem;
        }
        
        .why-content > p {
            font-size: 1.1rem;
            color: var(--gray);
            margin-bottom: 50px;
            line-height: 1.8;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-top: 20px;
        }
        
        .feature-card {
            background: white;
            padding: 30px 24px;
            border-radius: 24px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-card i {
            font-size: 2.5rem;
            color: var(--primary);
            margin-bottom: 16px;
        }
        
        .feature-card h4 {
            font-size: 1.2rem;
            margin-bottom: 12px;
            color: var(--primary-dark);
        }
        
        /* Timeline Section */
        .timeline-section {
            padding: 80px 0;
            background: white;
        }
        
        .section-title {
            text-align: center;
            color: var(--primary-dark);
            font-size: 2.2rem;
            margin-bottom: 50px;
        }
        
        .timeline {
            max-width: 900px;
            margin: 0 auto;
            position: relative;
        }
        
        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 3px;
            height: 100%;
            background: var(--primary);
        }
        
        .timeline-item {
            padding: 20px 40px;
            position: relative;
            width: 50%;
        }
        
        .timeline-item:nth-child(odd) {
            left: 0;
            text-align: right;
        }
        
        .timeline-item:nth-child(even) {
            left: 50%;
            text-align: left;
        }
        
        .timeline-content {
            background: var(--light);
            padding: 24px;
            border-radius: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .timeline-content:hover {
            transform: scale(1.02);
        }
        
        .year {
            font-weight: 800;
            color: var(--primary);
            font-size: 1.4rem;
            display: inline-block;
            margin-bottom: 8px;
        }
        
        /* Team Section */
        .team-section {
            padding: 80px 0;
            background: var(--light);
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-top: 50px;
        }
        
        .team-member {
            text-align: center;
            background: white;
            padding: 30px;
            border-radius: 28px;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .team-member:hover {
            transform: translateY(-8px);
        }
        
        .member-avatar {
            width: 130px;
            height: 130px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 3.5rem;
            color: white;
        }
        
        /* Call to Action */
        .cta-section {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            padding: 70px 0;
            text-align: center;
            color: white;
        }
        
        .cta-section h2 {
            font-size: 2.2rem;
            margin-bottom: 16px;
        }
        
        .cta-buttons {
            margin-top: 30px;
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-primary {
            padding: 14px 36px;
            background: var(--accent);
            color: var(--primary-dark);
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            display: inline-block;
        }
        
        .btn-primary:hover {
            background: #f4d35e;
            transform: translateY(-3px);
        }
        
        .btn-outline-light {
            padding: 14px 36px;
            background: transparent;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 600;
            border: 2px solid white;
            transition: var(--transition);
            display: inline-block;
        }
        
        .btn-outline-light:hover {
            background: white;
            color: var(--primary);
        }
        
        /* Footer */
        .site-footer {
            background: #0F2B23;
            color: #ccc;
            padding-top: 60px;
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
            color: white;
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .hero-fullscreen h1 {
                font-size: 2.2rem;
            }
            .hero-fullscreen p {
                font-size: 1rem;
            }
            .floating-animals i {
                font-size: 1.5rem;
                padding: 8px;
            }
            .timeline::before {
                left: 20px;
            }
            .timeline-item {
                width: 100%;
                padding-left: 50px;
                padding-right: 20px;
            }
            .timeline-item:nth-child(odd) {
                text-align: left;
            }
            .timeline-item:nth-child(even) {
                left: 0;
            }
            .mission-vision {
                grid-template-columns: 1fr;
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
            <nav class="navbar">
                <ul class="nav-menu">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php" class="active">About Us</a></li>
                    <li><a href="impact-map.php">Impact Map</a></li>
                    <li><a href="user/report.php">Report Issue</a></li>
                    <li><a href="auth/login.php" id="loginNavBtn">Login</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <!-- FULL SCREEN HERO with Forest Greenery Background -->
    <section class="hero-fullscreen">
        <div class="hero-content">
            <h1>Protecting Wildlife <br>in an Urbanizing World</h1>
            <p>We bridge the gap between urban development and nature conservation</p>
        </div>
        
        <!-- Floating Animals -->
        <div class="floating-animals">
            <i class="fas fa-deer"></i>
            <i class="fas fa-dove"></i>
            <i class="fas fa-butterfly"></i>
            <i class="fas fa-fox"></i>
            <i class="fas fa-tree"></i>
            <i class="fas fa-paw"></i>
        </div>
        
        <!-- Scroll Down Indicator -->
        <div class="scroll-indicator" onclick="document.getElementById('mission-section').scrollIntoView({behavior: 'smooth'})">
            <i class="fas fa-chevron-down"></i>
            <div>Scroll</div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <div class="container" id="mission-section">
        <div class="mission-vision">
            <div class="mv-card">
                <i class="fas fa-bullseye"></i>
                <h2>Our Mission</h2>
                <p>Empower communities to document and reverse wildlife habitat destruction caused by urban expansion through transparent collaboration and collective action.</p>
            </div>
            <div class="mv-card">
                <i class="fas fa-eye"></i>
                <h2>Our Vision</h2>
                <p>A future where cities and wildlife coexist sustainably — where every lost tree is tracked, every animal conflict is prevented, and the entire thriving biosphere becomes a legacy.</p>
            </div>
        </div>
    </div>

    <!-- Impact Stats Section - Live from Database -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div>
                    <div class="stat-number"><?php echo $stats['total_reports']; ?>+</div>
                    <div class="stat-label">Reports Filed</div>
                </div>
                <div>
                    <div class="stat-number"><?php echo $stats['total_acres']; ?></div>
                    <div class="stat-label">Acres Monitored</div>
                </div>
                <div>
                    <div class="stat-number"><?php echo $stats['active_workers']; ?></div>
                    <div class="stat-label">Active Rangers</div>
                </div>
                <div>
                    <div class="stat-number"><?php echo $stats['species_protected']; ?>+</div>
                    <div class="stat-label">Species Protected</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why This Platform Exists -->
    <section class="why-platform">
        <div class="container">
            <div class="why-content">
                <h2>Why This Platform Exists</h2>
                <p>Every day, 80 acres of natural habitat are lost to urban development. Species are disappearing, human-wildlife conflicts are rising, and current tracking systems are fragmented. WildGuard unifies data, empowers citizens, and provides actionable insights to decision-makers.</p>
                
                <div class="features-grid">
                    <?php foreach ($features as $feature): ?>
                    <div class="feature-card">
                        <i class="fas fa-<?php echo $feature['icon']; ?>"></i>
                        <h4><?php echo $feature['title']; ?></h4>
                        <p><?php echo $feature['desc']; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Our Journey Timeline - Dynamic from Database -->
    <section class="timeline-section">
        <div class="container">
            <h2 class="section-title">Our Journey</h2>
            <div class="timeline">
                <?php foreach ($timeline as $index => $item): ?>
                <div class="timeline-item">
                    <div class="timeline-content">
                        <div class="year"><?php echo $item['year']; ?></div>
                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                        <p><?php echo htmlspecialchars($item['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Meet Our Team - Dynamic from Database -->
    <section class="team-section">
        <div class="container">
            <h2 class="section-title">Meet the Team</h2>
            <p style="text-align: center; color: var(--gray); margin-bottom: 20px;">Dedicated conservationists, technologists, and wildlife experts</p>
            <div class="team-grid">
                <?php foreach ($team_members as $member): ?>
                <div class="team-member">
                    <div class="member-avatar"><i class="fas fa-<?php echo $member['icon']; ?>"></i></div>
                    <h4><?php echo htmlspecialchars($member['name']); ?></h4>
                    <p><?php echo htmlspecialchars($member['role']); ?></p>
                    <small style="color: var(--gray);"><?php echo htmlspecialchars($member['specialty']); ?></small>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="cta-section">
        <div class="container">
            <h2>Join the Movement</h2>
            <p style="opacity: 0.9;">Together, we can protect wildlife and create sustainable urban futures.</p>
            <div class="cta-buttons">
                <a href="user/report.php" class="btn-primary"><i class="fas fa-exclamation-triangle"></i> Report an Issue</a>
                <a href="auth/register.php" class="btn-outline-light"><i class="fas fa-user-plus"></i> Sign Up Today</a>
            </div>
        </div>
    </section>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard</div>
                <p>Protecting urban wildlife through collective action & smart mapping.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    <a href="#"><i class="fab fa-github"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Contact Us</h4>
                <p><i class="fas fa-envelope"></i> hello@wildguard.org</p>
                <p><i class="fas fa-phone-alt"></i> +1 (800) 557-WILD</p>
                <p><i class="fas fa-map-marker-alt"></i> 221B Conservation Ave</p>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="impact-map.php" style="color: #ccc; text-decoration: none;">Impact Map</a></li>
                    <li><a href="user/report.php" style="color: #ccc; text-decoration: none;">Report Issue</a></li>
                    <li><a href="auth/login.php" style="color: #ccc; text-decoration: none;">Login</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Newsletter</h4>
                <form id="subscribeForm" style="display: flex; margin-top: 12px;">
                    <input type="email" placeholder="Your email" style="flex: 1; padding: 10px; border: none; border-radius: 30px 0 0 30px; outline: none;">
                    <button type="submit" style="background: var(--accent); border: none; padding: 0 16px; border-radius: 0 30px 30px 0; cursor: pointer;"><i class="fas fa-paper-plane"></i></button>
                </form>
                <p style="margin-top: 12px; font-size: 0.8rem;">Stay informed about wildlife corridors</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2026 WildGuard — Urban Wildlife Intelligence. All rights reserved.</p>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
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
        
        // Newsletter form
        document.getElementById('subscribeForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            alert('📧 Thank you for subscribing! Wildlife alerts will be sent to your inbox.');
            e.target.reset();
        });
        
        // Check if user is logged in (PHP session check)
        <?php if (isset($_SESSION['user_id'])): ?>
        const loginBtn = document.getElementById('loginNavBtn');
        if(loginBtn) {
            loginBtn.innerHTML = 'Dashboard';
            loginBtn.href = 'user/dashboard.php';
        }
        <?php endif; ?>
    </script>
</body>
</html>