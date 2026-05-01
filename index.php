<?php
// index.php - Landing page with session check only
// Start session for login status (no database connection needed for landing page)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WildGuard | Protect Urban Wildlife</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            color: #2B2D42;
            min-height: 100vh;
            position: relative;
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

        /* Header */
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

        /* Hero Section */
        .hero {
            position: relative;
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.85), rgba(45, 106, 79, 0.8));
            min-height: 85vh;
            display: flex;
            align-items: center;
            text-align: center;
            color: white;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.unsplash.com/photo-1542273917363-3b1817f69a2d?q=80&w=2074&auto=format');
            background-size: cover;
            background-position: center;
            opacity: 0.2;
            pointer-events: none;
        }

        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 800;
        }

        .highlight {
            color: var(--accent);
        }

        .hero p {
            font-size: 1.2rem;
            margin-top: 20px;
        }

        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn-primary, .btn-secondary {
            padding: 14px 32px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            display: inline-block;
        }

        .btn-primary {
            background: var(--accent);
            color: var(--primary-dark);
        }

        .btn-secondary {
            border: 2px solid white;
            color: white;
        }

        .btn-primary:hover, .btn-secondary:hover {
            transform: translateY(-3px);
        }

        /* Stats Bar */
        .stats-bar {
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.92), rgba(45, 106, 79, 0.92));
            backdrop-filter: blur(8px);
            padding: 30px;
            border-radius: 24px;
            margin: 40px 0;
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 30px;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .stat-item {
            text-align: center;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 800;
            color: var(--accent);
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Problem Section */
        .problem-section, .features-section, .about-short {
            padding: 80px 0;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-size: 2.2rem;
            color: var(--primary-dark);
        }

        .problem-grid, .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .problem-card, .feature-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(5px);
            padding: 32px;
            border-radius: 24px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid rgba(45, 106, 79, 0.1);
        }

        .problem-card:hover, .feature-card:hover {
            transform: translateY(-5px);
        }

        .icon-circle {
            width: 80px;
            height: 80px;
            background: rgba(45, 106, 79, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
            color: var(--primary);
        }

        .features-section {
            background: var(--primary-dark);
        }

        .features-section .feature-card {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .features-section .feature-card i {
            color: var(--accent);
        }

        /* About Section */
        .about-flex {
            display: flex;
            gap: 50px;
            align-items: center;
            flex-wrap: wrap;
        }

        .about-text {
            flex: 1;
        }

        .about-text h2 {
            font-size: 2rem;
            color: var(--primary-dark);
            margin-bottom: 20px;
        }

        .about-text p {
            margin-bottom: 16px;
            color: var(--gray);
        }

        .about-img {
            flex: 1;
            text-align: center;
            font-size: 8rem;
            color: var(--primary);
        }

        .btn-outline {
            display: inline-block;
            padding: 12px 28px;
            border: 2px solid var(--primary);
            border-radius: 50px;
            text-decoration: none;
            color: var(--primary);
            font-weight: 600;
            transition: var(--transition);
            margin-top: 16px;
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        /* Footer */
        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding: 60px 0 20px;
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

        /* Floating Leaves */
        .floating-leaf {
            position: fixed;
            font-size: 1.2rem;
            opacity: 0.12;
            pointer-events: none;
            z-index: 0;
            animation: floatLeaf 8s ease-in-out infinite;
        }

        @keyframes floatLeaf {
            0%, 100% { transform: translateY(0px) rotate(0deg); }
            50% { transform: translateY(-25px) rotate(10deg); }
        }

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .hero h1 {
                font-size: 2rem;
            }
            .about-flex {
                flex-direction: column;
            }
            .stats-bar {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</head>
<body>

    <!-- Floating Leaves -->
    <div class="floating-leaf" style="top: 15%; left: 5%; animation-duration: 6s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="top: 35%; right: 8%; animation-duration: 7s; animation-delay: 1s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="bottom: 25%; left: 12%; animation-duration: 5s; animation-delay: 2s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="top: 65%; right: 15%; animation-duration: 6.5s;"><i class="fas fa-leaf"></i></div>
    <div class="floating-leaf" style="bottom: 10%; right: 20%; animation-duration: 5.5s; animation-delay: 0.5s;"><i class="fas fa-leaf"></i></div>

    <header class="site-header">
        <div class="container nav-container">
            <div class="logo">
                <i class="fas fa-paw"></i> 
                <span>WildGuard</span>
            </div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="index.php" class="active">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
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

    <section class="hero">
        <div class="container hero-content">
            <h1>Urban Expansion is Destroying <span class="highlight">Wildlife Habitats</span></h1>
            <p>Track, Report, and Protect Wildlife Around You</p>
            <div class="hero-buttons">
                <a href="impact-map.php" class="btn-primary"><i class="fas fa-map-marked-alt"></i> Explore Impact</a>
                <a href="user/report.php" class="btn-secondary"><i class="fas fa-exclamation-triangle"></i> Report Wildlife Issue</a>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="stats-bar">
            <div class="stat-item">
                <div class="stat-number">247+</div>
                <div class="stat-label">Reports Submitted</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">18</div>
                <div class="stat-label">Active Workers</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">1,284</div>
                <div class="stat-label">Acres Lost (2026)</div>
            </div>
        </div>
    </div>

    <section class="problem-section">
        <div class="container">
            <div class="section-header">
                <h2>The Crisis Beneath Concrete</h2>
                <p>Urban sprawl silently destroys nature — we make the invisible visible</p>
            </div>
            <div class="problem-grid">
                <div class="problem-card">
                    <div class="icon-circle"><i class="fas fa-tree"></i></div>
                    <h3>Loss of Habitat</h3>
                    <p>Every minute, 80 acres of natural habitat are lost to urban development, fragmenting ecosystems.</p>
                </div>
                <div class="problem-card">
                    <div class="icon-circle"><i class="fas fa-skull-crossbones"></i></div>
                    <h3>Human-Wildlife Conflict</h3>
                    <p>Encounters between people and displaced animals rise by 43% in expanding suburbs.</p>
                </div>
                <div class="problem-card">
                    <div class="icon-circle"><i class="fas fa-industry"></i></div>
                    <h3>Pollution Impact</h3>
                    <p>Runoff, light, and noise pollution from cities disrupt migration and breeding.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="features-section">
        <div class="container">
            <div class="section-header">
                <h2 style="color: white;">Powerful Tools for Change</h2>
                <p style="color: rgba(255,255,255,0.8);">From citizens to decision-makers — one platform to restore balance</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="fas fa-map-pin"></i>
                    <h3>Location Search</h3>
                    <p>Find wildlife impact near any address</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-pen-alt"></i>
                    <h3>Report Issues</h3>
                    <p>Submit photos and location of concerns</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-chart-line"></i>
                    <h3>Analytics</h3>
                    <p>Track trends and measure impact</p>
                </div>
                <div class="feature-card">
                    <i class="fas fa-tasks"></i>
                    <h3>Task Management</h3>
                    <p>Fieldworkers receive mitigation tasks</p>
                </div>
            </div>
        </div>
    </section>

    <section class="about-short">
        <div class="container about-flex">
            <div class="about-text">
                <h2>Our Mission & Vision</h2>
                <p><strong>Mission:</strong> Empower communities to document and reverse wildlife habitat destruction caused by urban expansion through transparent technology.</p>
                <p><strong>Vision:</strong> A future where cities and wildlife coexist sustainably — where every lost tree is tracked.</p>
                <p><strong>Why this platform exists:</strong> Because data saves species. Developers, citizens, and governments need one unified truth.</p>
                <a href="about.php" class="btn-outline">Learn more <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="about-img">
                <i class="fas fa-hand-holding-heart"></i>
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
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="impact-map.php">Impact Map</a></li>
                    <li><a href="user/report.php">Report Issue</a></li>
                    <li><a href="auth/login.php">Login</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Newsletter</h4>
                <form id="newsletterForm" style="display: flex;">
                    <input type="email" placeholder="Your email" style="flex: 1; padding: 12px; border: none; border-radius: 30px 0 0 30px; outline: none;">
                    <button type="submit" style="background: var(--accent); border: none; padding: 0 16px; border-radius: 0 30px 30px 0; cursor: pointer;"><i class="fas fa-paper-plane"></i></button>
                </form>
                <p style="margin-top: 12px; font-size: 0.8rem;">Stay updated on wildlife conservation</p>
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
        document.getElementById('newsletterForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            alert('📧 Thank you for subscribing! Wildlife alerts will be sent to your inbox.');
            e.target.reset();
        });

        // Check if user is logged in and update login button
        <?php if (isset($_SESSION['user_id'])): ?>
        const loginBtn = document.getElementById('loginNavBtn');
        if(loginBtn) {
            loginBtn.innerHTML = '<i class="fas fa-user-circle"></i> Dashboard';
            loginBtn.href = 'user/dashboard.php';
        }
        <?php endif; ?>
    </script>
</body>
</html>