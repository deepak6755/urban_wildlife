<?php
// contact.php - Dynamic Contact page with database storage
require_once 'auth/db.php';

$success = '';
$error = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_contact'])) {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = $_POST['subject'] ?? 'general';
    $message = trim($_POST['message'] ?? '');
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    
    // Validation
    if (empty($full_name) || empty($email) || empty($message)) {
        $error = 'Please fill in all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Insert into database using PDO
        $stmt = $pdo->prepare("INSERT INTO contact_messages (user_id, full_name, email, phone, subject, message, status) VALUES (?, ?, ?, ?, ?, ?, 'unread')");
        
        if ($stmt->execute([$user_id, $full_name, $email, $phone, $subject, $message])) {
            $success = 'Thank you for contacting us! Our team will respond within 24 hours.';
            // Clear form data from POST
            $_POST = [];
        } else {
            $error = 'Something went wrong. Please try again later.';
        }
    }
}

// Get contact info from database (for dynamic display - admin can edit)
$contact_info = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'contact_%'");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $contact_info[$row['setting_key']] = $row['setting_value'];
}

// Set default contact info if not found in database
$contact_email = $contact_info['contact_email'] ?? 'hello@wildguard.org';
$contact_phone = $contact_info['contact_phone'] ?? '+1 (800) 557-WILD';
$contact_address = $contact_info['contact_address'] ?? '221B Conservation Avenue, Nairobi, Kenya / Berlin, Germany';
$support_email = $contact_info['contact_support_email'] ?? 'support@wildguard.org';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - WildGuard | Get in Touch</title>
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
            --danger: #EF476F;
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
            line-height: 1.6;
            position: relative;
            min-height: 100vh;
        }

        /* Forest Background Image */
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

        /* Green gradient overlay */
        body::after {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(45, 106, 79, 0.08), rgba(27, 67, 50, 0.12));
            z-index: -1;
            pointer-events: none;
        }

        .container {
            max-width: 1280px;
            margin: 0 auto;
            padding: 0 32px;
        }

        /* Header with glass effect */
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

        /* Contact Hero with Forest Background Image */
        .contact-hero {
            position: relative;
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.75), rgba(45, 106, 79, 0.7)), 
                        url('https://images.pexels.com/photos/957024/forest-trees-perspective-bright-957024.jpeg?auto=compress&cs=tinysrgb&w=1920&h=600&fit=crop');
            background-size: cover;
            background-position: center 30%;
            background-attachment: fixed;
            padding: 100px 0;
            text-align: center;
            color: white;
            overflow: hidden;
        }

        .contact-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle, transparent 30%, rgba(0,0,0,0.3) 100%);
            pointer-events: none;
        }

        .contact-hero h1 {
            font-size: 3.5rem;
            margin-bottom: 20px;
            font-weight: 800;
            position: relative;
            z-index: 2;
        }

        .contact-hero p {
            font-size: 1.2rem;
            max-width: 600px;
            margin: 0 auto;
            opacity: 0.95;
            position: relative;
            z-index: 2;
        }

        /* Main Content Area with Forest Background Images */
        .contact-wrapper {
            position: relative;
            background: url('https://images.pexels.com/photos/158607/forest-trees-green-woods-158607.jpeg?auto=compress&cs=tinysrgb&w=1920&h=1080&fit=crop');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            padding: 80px 0;
            position: relative;
            overflow: hidden;
        }

        .contact-wrapper::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(27, 67, 50, 0.85), rgba(45, 106, 79, 0.8));
            z-index: 1;
        }

        /* Animated Trees Overlay */
        .bg-trees {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
            z-index: 1;
        }

        .tree {
            position: absolute;
            bottom: 0;
            font-size: 70px;
            opacity: 0.2;
            animation: swayTree 4s ease-in-out infinite;
            color: white;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .tree1 { left: 3%; font-size: 90px; animation-delay: 0s; }
        .tree2 { left: 12%; font-size: 110px; animation-delay: 0.5s; }
        .tree3 { left: 22%; font-size: 80px; animation-delay: 1s; }
        .tree4 { left: 32%; font-size: 100px; animation-delay: 0.3s; }
        .tree5 { left: 45%; font-size: 120px; animation-delay: 0.8s; }
        .tree6 { left: 58%; font-size: 95px; animation-delay: 0.2s; }
        .tree7 { left: 70%; font-size: 105px; animation-delay: 0.7s; }
        .tree8 { left: 82%; font-size: 85px; animation-delay: 0.4s; }
        .tree9 { left: 92%; font-size: 75px; animation-delay: 0.9s; }

        @keyframes swayTree {
            0%, 100% { transform: rotate(0deg) translateX(0); }
            50% { transform: rotate(3deg) translateX(-8px); }
        }

        .tree i {
            filter: drop-shadow(0 5px 15px rgba(0,0,0,0.3));
        }

        /* Floating animals */
        .floating-animal {
            position: absolute;
            font-size: 2.5rem;
            opacity: 0.35;
            animation: floatAnimal 6s ease-in-out infinite;
            z-index: 1;
            color: white;
            text-shadow: 0 0 5px rgba(0,0,0,0.5);
        }

        @keyframes floatAnimal {
            0%, 100% { transform: translateY(0px) translateX(0px); }
            50% { transform: translateY(-25px) translateX(15px); }
        }

        .animal1 { top: 12%; left: 5%; animation-duration: 5s; }
        .animal2 { top: 65%; right: 8%; animation-duration: 7s; animation-delay: 1s; }
        .animal3 { bottom: 15%; left: 15%; animation-duration: 4.5s; animation-delay: 2s; }
        .animal4 { top: 35%; right: 18%; animation-duration: 6s; }
        .animal5 { bottom: 40%; left: 35%; animation-duration: 5.5s; animation-delay: 0.5s; }

        /* Contact Card - Glassmorphism with Forest theme */
        .contact-card {
            max-width: 750px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border-radius: 48px;
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
            z-index: 10;
            border: 1px solid rgba(255,255,255,0.4);
        }

        .contact-header {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 45px 40px;
            text-align: center;
            position: relative;
        }

        .contact-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('https://images.pexels.com/photos/235985/pexels-photo-235985.jpeg?auto=compress&cs=tinysrgb&w=600&h=400&fit=crop');
            background-size: cover;
            background-position: center;
            opacity: 0.15;
            pointer-events: none;
        }

        .contact-header h2 {
            font-size: 2rem;
            margin-bottom: 8px;
            position: relative;
        }

        .contact-header p {
            position: relative;
        }

        .contact-details {
            padding: 40px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 30px;
            background: white;
        }

        .detail-item {
            text-align: center;
            padding: 25px 20px;
            border-radius: 24px;
            transition: var(--transition);
            background: var(--light);
            position: relative;
            overflow: hidden;
        }

        .detail-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--accent2));
        }

        .detail-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }

        .detail-item i {
            font-size: 2.8rem;
            background: linear-gradient(135deg, var(--primary), var(--accent2));
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            margin-bottom: 15px;
        }

        .detail-item h4 {
            color: var(--primary-dark);
            margin-bottom: 8px;
        }

        .detail-item p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        /* Contact Form */
        .contact-form-section {
            padding: 40px;
            background: white;
        }

        .contact-form-section h3 {
            font-size: 1.6rem;
            color: var(--primary-dark);
            margin-bottom: 28px;
            text-align: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-family: inherit;
            font-size: 1rem;
            transition: var(--transition);
            background: var(--light);
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn-submit {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .btn-submit:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: <?php echo $success ? 'flex' : 'none'; ?>;
            align-items: center;
            gap: 12px;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 16px;
            border-radius: 16px;
            margin-bottom: 20px;
            display: <?php echo $error ? 'flex' : 'none'; ?>;
            align-items: center;
            gap: 12px;
        }

        /* Map Section with Forest image */
        .map-section {
            background: white;
            padding: 40px;
            border-top: 1px solid var(--border);
        }

        .map-placeholder {
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-radius: 24px;
            height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            background-image: url('https://images.pexels.com/photos/240040/pexels-photo-240040.jpeg?auto=compress&cs=tinysrgb&w=1200&h=400&fit=crop');
            background-size: cover;
            background-position: center;
        }

        .map-placeholder::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(45, 106, 79, 0.6);
        }

        .map-placeholder i {
            font-size: 4rem;
            color: white;
            opacity: 0.9;
            position: relative;
            z-index: 2;
        }

        .map-placeholder span {
            position: relative;
            z-index: 2;
            color: white;
            font-weight: 600;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.5);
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

        @media (max-width: 768px) {
            .nav-menu {
                display: none;
            }
            .hamburger {
                display: block;
            }
            .contact-hero h1 {
                font-size: 2rem;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .contact-details {
                grid-template-columns: 1fr;
            }
            .tree {
                font-size: 40px;
            }
            .floating-animal {
                font-size: 1.5rem;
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
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="impact-map.php">Impact Map</a></li>
                    <li><a href="user/report.php">Report Issue</a></li>
                    <li><a href="auth/login.php">Login</a></li>
                    <li><a href="contact.php" class="active">Contact</a></li>
                </ul>
                <div class="hamburger">
                    <i class="fas fa-bars"></i>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section with Forest Image -->
    <section class="contact-hero">
        <div class="container">
            <h1>Get in Touch</h1>
            <p>Have questions, feedback, or want to collaborate? We'd love to hear from you.</p>
        </div>
    </section>

    <!-- Main Contact Area with Forest Background Images -->
    <div class="contact-wrapper">
        <!-- Background Silhouette Trees -->
        <div class="bg-trees">
            <div class="tree tree1"><i class="fas fa-tree"></i></div>
            <div class="tree tree2"><i class="fas fa-tree"></i></div>
            <div class="tree tree3"><i class="fas fa-tree"></i></div>
            <div class="tree tree4"><i class="fas fa-tree"></i></div>
            <div class="tree tree5"><i class="fas fa-tree"></i></div>
            <div class="tree tree6"><i class="fas fa-tree"></i></div>
            <div class="tree tree7"><i class="fas fa-tree"></i></div>
            <div class="tree tree8"><i class="fas fa-tree"></i></div>
            <div class="tree tree9"><i class="fas fa-tree"></i></div>
        </div>

        <!-- Floating Animals -->
        <div class="floating-animal animal1"><i class="fas fa-dove"></i></div>
        <div class="floating-animal animal2"><i class="fas fa-butterfly"></i></div>
        <div class="floating-animal animal3"><i class="fas fa-deer"></i></div>
        <div class="floating-animal animal4"><i class="fas fa-fox"></i></div>
        <div class="floating-animal animal5"><i class="fas fa-dog"></i></div>

        <div class="container">
            <div class="contact-card">
                <div class="contact-header">
                    <h2><i class="fas fa-headset"></i> We're Here to Help</h2>
                    <p>Our team typically responds within 24 hours</p>
                </div>

                <div class="contact-details">
                    <div class="detail-item">
                        <i class="fas fa-envelope"></i>
                        <h4>Email Us</h4>
                        <p><?php echo htmlspecialchars($contact_email); ?></p>
                        <p><small><?php echo htmlspecialchars($support_email); ?></small></p>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-phone-alt"></i>
                        <h4>Call Us</h4>
                        <p><?php echo htmlspecialchars($contact_phone); ?></p>
                        <p><small>Mon-Fri, 9am-6pm EST</small></p>
                    </div>
                    <div class="detail-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <h4>Visit Us</h4>
                        <p><?php echo htmlspecialchars($contact_address); ?></p>
                    </div>
                </div>

                <div class="contact-form-section">
                    <h3><i class="fas fa-paper-plane"></i> Send us a message</h3>
                    
                    <?php if ($success): ?>
                    <div class="success-message">
                        <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
                        <div>
                            <strong>Message sent successfully!</strong><br>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-triangle" style="font-size: 1.5rem;"></i>
                        <div>
                            <strong>Error!</strong><br>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <div class="form-row">
                            <div class="form-group">
                                <input type="text" name="full_name" placeholder="Your full name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <input type="email" name="email" placeholder="Email address" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <input type="tel" name="phone" placeholder="Phone number (optional)" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                            </div>
                            <div class="form-group">
                                <select name="subject">
                                    <option value="general" <?php echo (($_POST['subject'] ?? '') == 'general') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="report" <?php echo (($_POST['subject'] ?? '') == 'report') ? 'selected' : ''; ?>>Report Issue</option>
                                    <option value="partnership" <?php echo (($_POST['subject'] ?? '') == 'partnership') ? 'selected' : ''; ?>>Partnership / Collaboration</option>
                                    <option value="volunteer" <?php echo (($_POST['subject'] ?? '') == 'volunteer') ? 'selected' : ''; ?>>Volunteer Opportunity</option>
                                    <option value="feedback" <?php echo (($_POST['subject'] ?? '') == 'feedback') ? 'selected' : ''; ?>>Feedback</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <textarea name="message" rows="5" placeholder="Your message..." required><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                        </div>
                        <button type="submit" name="submit_contact" class="btn-submit">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </form>
                </div>

                <div class="map-section">
                    <h4 style="margin-bottom: 16px; color: var(--primary-dark);"><i class="fas fa-globe-americas"></i> Our Global Presence</h4>
                    <div class="map-placeholder">
                        <i class="fas fa-map-marked-alt"></i>
                        <span>📍 Offices in Nairobi & Berlin | Partners in 12+ Countries</span>
                    </div>
                </div>
            </div>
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
                    <a href="#"><i class="fab fa-github"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul style="list-style: none;">
                    <li><a href="impact-map.php" style="color: #ccc; text-decoration: none;">Impact Map</a></li>
                    <li><a href="user/report.php" style="color: #ccc; text-decoration: none;">Report Issue</a></li>
                    <li><a href="auth/login.php" style="color: #ccc; text-decoration: none;">Login</a></li>
                    <li><a href="about.php" style="color: #ccc; text-decoration: none;">About Us</a></li>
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

        // Check if user is logged in and update login link
        <?php if (isset($_SESSION['user_id'])): ?>
        const loginLink = document.querySelector('a[href="auth/login.php"]');
        if(loginLink) {
            loginLink.innerHTML = 'Dashboard';
            loginLink.href = 'user/dashboard.php';
        }
        <?php endif; ?>
    </script>
</body>
</html>