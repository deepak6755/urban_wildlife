<?php
require_once '../auth/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $issue_type = $_POST['issue_type'] ?? '';
    $address = trim($_POST['address'] ?? '');
    $latitude = $_POST['latitude'] ?? null;
    $longitude = $_POST['longitude'] ?? null;
    $urgency = $_POST['urgency'] ?? 'medium';
    
    if (empty($title) || empty($description) || empty($address)) {
        $error = 'Please fill all required fields';
    } else {
        $stmt = $pdo->prepare("INSERT INTO wildlife_reports (user_id, title, description, issue_type, address, latitude, longitude, urgency, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        if ($stmt->execute([$user['id'], $title, $description, $issue_type, $address, $latitude, $longitude, $urgency])) {
            $success = 'Report submitted successfully! Our team will review it.';
        } else {
            $error = 'Failed to submit report. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Wildlife Issue - WildGuard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,600;14..32,700&display=swap" rel="stylesheet">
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
            --shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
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
            opacity: 0.15;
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
            background: linear-gradient(135deg, rgba(45, 106, 79, 0.08), rgba(27, 67, 50, 0.12));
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
        
        .report-container {
            max-width: 800px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border-radius: 32px;
            box-shadow: var(--shadow);
            overflow: hidden;
            border: 1px solid rgba(45, 106, 79, 0.2);
        }
        
        .report-header {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            color: white;
            padding: 32px 40px;
            text-align: center;
        }
        
        .report-header h1 {
            font-size: 2rem;
            margin-bottom: 8px;
        }
        
        .report-form {
            padding: 40px;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark);
        }
        
        .form-group label i {
            color: var(--primary);
            width: 24px;
        }
        
        .form-group input, 
        .form-group select, 
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 12px;
            font-family: inherit;
            font-size: 1rem;
            background: rgba(248, 249, 250, 0.9);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 40px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(45, 106, 79, 0.3);
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: <?php echo empty($success) ? 'none' : 'block'; ?>;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: <?php echo empty($error) ? 'none' : 'block'; ?>;
        }
        
        .btn-logout {
            background: var(--danger);
            color: white;
            padding: 8px 20px;
            border-radius: 40px;
            text-decoration: none;
        }
        
        .site-footer {
            background: rgba(15, 43, 35, 0.95);
            backdrop-filter: blur(5px);
            color: #ccc;
            padding-top: 50px;
            margin-top: 60px;
        }
        
        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-bottom {
            text-align: center;
            padding: 20px;
            border-top: 1px solid #2c4a3a;
        }
        
        @media (max-width: 768px) {
            .nav-menu { display: none; }
            .hamburger { display: block; }
            .form-row { grid-template-columns: 1fr; }
            .report-form { padding: 24px; }
        }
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
                    <li><a href="report.php" class="active">Report Issue</a></li>
                    <li><a href="status.php">My Reports</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>
    
    <div class="report-container">
        <div class="report-header">
            <i class="fas fa-paw" style="font-size: 2.5rem; margin-bottom: 12px;"></i>
            <h1>Report Wildlife Issue</h1>
            <p>Your report helps protect urban wildlife and habitats</p>
        </div>
        
        <div class="report-form">
            <?php if ($success): ?>
                <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Issue Type</label>
                    <select name="issue_type" required>
                        <option value="">Select issue category</option>
                        <option value="injured_animal">🐾 Injured / Sick Animal</option>
                        <option value="habitat_damage">🌳 Habitat Destruction</option>
                        <option value="human_conflict">⚠️ Human-Wildlife Conflict</option>
                        <option value="pollution">🏭 Pollution Impact</option>
                        <option value="other">📌 Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Short Title</label>
                    <input type="text" name="title" placeholder="e.g., Injured fox near park" required>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Detailed Description</label>
                    <textarea name="description" rows="4" placeholder="Describe what you observed..." required></textarea>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt"></i> Location Address</label>
                    <input type="text" name="address" placeholder="Street address / landmark" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-latitude"></i> Latitude</label>
                        <input type="text" name="latitude" placeholder="Latitude (optional)">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-longitude-alt"></i> Longitude</label>
                        <input type="text" name="longitude" placeholder="Longitude (optional)">
                    </div>
                </div>
                
                <div class="form-group">
                    <label><i class="fas fa-bolt"></i> Urgency Level</label>
                    <select name="urgency">
                        <option value="low">🟢 Low - Non urgent</option>
                        <option value="medium">🟡 Medium - Needs attention</option>
                        <option value="high">🔴 High - Immediate action</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-submit"><i class="fas fa-paper-plane"></i> Submit Report</button>
            </form>
        </div>
    </div>
    
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <div class="footer-logo"><i class="fas fa-paw"></i> WildGuard</div>
                <p>Protecting urban wildlife through collective action.</p>
            </div>
            <div class="footer-col"><h4>Contact</h4><p>hello@wildguard.org</p></div>
        </div>
        <div class="footer-bottom"><p>&copy; 2026 WildGuard — Urban Wildlife Intelligence</p></div>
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