<?php
require_once '../auth/db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
$search_results = [];
$search_performed = false;
$error = '';

// Handle search request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search'])) {
    $state = trim($_POST['state'] ?? '');
    $city = trim($_POST['city'] ?? '');
    
    if (empty($state) && empty($city)) {
        $error = 'Please enter at least a state or city to search';
    } else {
        $search_performed = true;
        
        // Build query to search reports by location
        $query = "SELECT r.*, u.full_name as reporter_name 
                  FROM wildlife_reports r 
                  LEFT JOIN users u ON r.user_id = u.id 
                  WHERE 1=1";
        $params = [];
        
        if (!empty($city)) {
            $query .= " AND r.address LIKE ?";
            $params[] = "%$city%";
        }
        
        if (!empty($state)) {
            $query .= " AND r.address LIKE ?";
            $params[] = "%$state%";
        }
        
        $query .= " ORDER BY FIELD(r.urgency, 'high', 'medium', 'low'), r.created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $search_results = $stmt->fetchAll();
    }
}

// Get unique states/cities for dropdown (from existing reports)
$stmt = $pdo->query("SELECT DISTINCT address FROM wildlife_reports WHERE address IS NOT NULL AND address != '' LIMIT 50");
$locations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Wildlife Impact - WildGuard</title>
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

        /* Search Section */
        .search-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 32px;
            padding: 40px;
            margin: 40px 0;
            box-shadow: var(--shadow);
            border: 1px solid rgba(45, 106, 79, 0.15);
        }

        .search-title {
            text-align: center;
            margin-bottom: 30px;
        }

        .search-title h1 {
            font-size: 2.2rem;
            color: var(--primary-dark);
            margin-bottom: 10px;
        }

        .search-title p {
            color: var(--gray);
        }

        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
        }

        .btn-search {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: white;
            border: none;
            border-radius: 16px;
            padding: 14px 32px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(45, 106, 79, 0.3);
        }

        /* Results Section */
        .results-section {
            margin-top: 40px;
        }

        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .results-count {
            background: var(--primary);
            color: white;
            padding: 6px 16px;
            border-radius: 40px;
            font-size: 0.9rem;
        }

        /* Impact Cards */
        .impact-card {
            background: white;
            border-radius: 24px;
            padding: 24px;
            margin-bottom: 24px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border-left: 5px solid var(--primary);
        }

        .impact-card:hover {
            transform: translateY(-3px);
        }

        .impact-card.high {
            border-left-color: var(--danger);
        }

        .impact-card.medium {
            border-left-color: #E9C46A;
        }

        .impact-card.low {
            border-left-color: var(--primary);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .report-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-dark);
        }

        .urgency-badge {
            padding: 6px 14px;
            border-radius: 40px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .urgency-high {
            background: #fee2e2;
            color: var(--danger);
        }

        .urgency-medium {
            background: #fff3e0;
            color: #e9a23b;
        }

        .urgency-low {
            background: #e3f5ec;
            color: var(--primary);
        }

        .card-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 20px 0;
            padding: 20px;
            background: var(--light);
            border-radius: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .detail-item i {
            font-size: 1.5rem;
            color: var(--primary);
            width: 35px;
        }

        .detail-item strong {
            display: block;
            font-size: 0.8rem;
            color: var(--gray);
        }

        .detail-item span {
            font-size: 1rem;
            font-weight: 500;
        }

        .species-list {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .species-tag {
            background: #e8f5e9;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--primary-dark);
        }

        .no-results {
            text-align: center;
            padding: 60px;
            background: rgba(255,255,255,0.9);
            border-radius: 32px;
        }

        .no-results i {
            font-size: 4rem;
            color: var(--gray);
            margin-bottom: 20px;
        }

        /* Footer */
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
            .search-form {
                flex-direction: column;
            }
            .btn-search {
                justify-content: center;
            }
            .card-details {
                grid-template-columns: 1fr;
            }
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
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
                    <li><a href="search.php" class="active">Search Impact</a></li>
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

    <div class="container">
        <!-- Search Section -->
        <div class="search-section">
            <div class="search-title">
                <h1><i class="fas fa-search-location"></i> Search Wildlife Impact</h1>
                <p>Enter state and city to see wildlife affected, issue types, and severity in your area</p>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="search-form">
                    <div class="form-group">
                        <label><i class="fas fa-city"></i> State</label>
                        <input type="text" name="state" placeholder="e.g., California, New York, Texas" 
                               value="<?php echo htmlspecialchars($_POST['state'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-map-marker-alt"></i> City (Optional)</label>
                        <input type="text" name="city" placeholder="e.g., Los Angeles, Austin, Miami"
                               value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                    </div>
                </div>
                <div style="text-align: center;">
                    <button type="submit" name="search" class="btn-search">
                        <i class="fas fa-search"></i> Search Wildlife Impact
                    </button>
                </div>
            </form>
        </div>

        <!-- Results Section -->
        <?php if ($search_performed): ?>
            <div class="results-section">
                <div class="results-header">
                    <h2><i class="fas fa-chart-line"></i> Impact Results</h2>
                    <div class="results-count">
                        <i class="fas fa-file-alt"></i> <?php echo count($search_results); ?> reports found
                    </div>
                </div>

                <?php if (empty($search_results)): ?>
                    <div class="no-results">
                        <i class="fas fa-leaf"></i>
                        <h3>No wildlife reports found in this area</h3>
                        <p>Be the first to report an issue in your location!</p>
                        <a href="report.php" class="btn-logout" style="background: var(--primary); display: inline-block; margin-top: 20px;">
                            <i class="fas fa-pen-alt"></i> Report Now
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($search_results as $report): ?>
                        <div class="impact-card <?php echo htmlspecialchars($report['urgency']); ?>">
                            <div class="card-header">
                                <span class="report-title">
                                    <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($report['title']); ?>
                                </span>
                                <span class="urgency-badge urgency-<?php echo htmlspecialchars($report['urgency']); ?>">
                                    <?php echo $report['urgency'] === 'high' ? '🔴 HIGH' : ($report['urgency'] === 'medium' ? '🟡 MEDIUM' : '🟢 LOW'); ?>
                                </span>
                            </div>

                            <div class="card-details">
                                <div class="detail-item">
                                    <i class="fas fa-tag"></i>
                                    <div>
                                        <strong>Issue Type</strong>
                                        <span><?php echo ucwords(str_replace('_', ' ', htmlspecialchars($report['issue_type'] ?? 'Not specified'))); ?></span>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <div>
                                        <strong>Location</strong>
                                        <span><?php echo htmlspecialchars($report['address']); ?></span>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-clock"></i>
                                    <div>
                                        <strong>Reported On</strong>
                                        <span><?php echo date('M d, Y', strtotime($report['created_at'])); ?></span>
                                    </div>
                                </div>
                                <div class="detail-item">
                                    <i class="fas fa-chart-simple"></i>
                                    <div>
                                        <strong>Status</strong>
                                        <span><?php echo ucfirst(htmlspecialchars($report['status'])); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-item" style="margin-bottom: 15px;">
                                <i class="fas fa-align-left"></i>
                                <div>
                                    <strong>Description</strong>
                                    <span><?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 200))); ?>...</span>
                                </div>
                            </div>

                            <!-- Wildlife Affected Section -->
                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid var(--border);">
                                <strong><i class="fas fa-paw"></i> Wildlife Affected:</strong>
                                <div class="species-list">
                                    <?php 
                                    // Common wildlife per region (demo data)
                                    $wildlife_by_region = [
                                        'California' => ['Mountain Lions', 'Coyotes', 'Red-tailed Hawks', 'Bobcats'],
                                        'New York' => ['Eastern Coyotes', 'White-tailed Deer', 'Red Foxes', 'Ospreys'],
                                        'Texas' => ['Armadillos', 'Mexican Free-tailed Bats', 'Coyotes', 'Bobcats'],
                                        'Florida' => ['Florida Panthers', 'Manatees', 'Sea Turtles', 'Alligators'],
                                        'default' => ['Deer', 'Foxes', 'Songbirds', 'Rabbits', 'Owls']
                                    ];
                                    
                                    $state = $_POST['state'] ?? '';
                                    $wildlife = $wildlife_by_region[$state] ?? $wildlife_by_region['default'];
                                    
                                    foreach ($wildlife as $animal):
                                    ?>
                                        <span class="species-tag">
                                            <i class="fas fa-paw"></i> <?php echo $animal; ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>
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
                    <li><a href="status.php" style="color: #ccc;">My Reports</a></li>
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