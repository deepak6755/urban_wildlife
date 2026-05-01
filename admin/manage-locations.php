<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Handle adding new zone
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_zone'])) {
    $zone_name = $_POST['zone_name'];
    $acres_lost = $_POST['acres_lost'];
    $species_affected = $_POST['species_affected'];
    $priority_level = $_POST['priority_level'];
    
    $stmt = $pdo->prepare("INSERT INTO habitat_zones (zone_name, acres_lost, species_affected, priority_level) VALUES (?, ?, ?, ?)");
    $stmt->execute([$zone_name, $acres_lost, $species_affected, $priority_level]);
    $success = "Zone added successfully!";
}

// Handle delete zone
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM habitat_zones WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    $success = "Zone deleted successfully!";
}

// Get all zones
$zones = $pdo->query("SELECT * FROM habitat_zones ORDER BY priority_level, acres_lost DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Impact Locations - Admin</title>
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
        .logo { font-size: 1.6rem; font-weight: 800; background: linear-gradient(135deg, var(--primary), #FF9F1C); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .nav-menu { display: flex; gap: 28px; list-style: none; }
        .nav-menu a { text-decoration: none; font-weight: 500; color: #2B2D42; transition: var(--transition); }
        .nav-menu a:hover { color: var(--primary); }
        .hamburger { display: none; font-size: 1.8rem; cursor: pointer; }
        .btn-logout { background: var(--danger); color: white; padding: 8px 20px; border-radius: 40px; text-decoration: none; }
        .btn-primary { background: var(--primary); color: white; padding: 12px 20px; border: none; border-radius: 40px; cursor: pointer; }
        .btn-outline { padding: 4px 12px; border: 2px solid var(--primary); border-radius: 40px; text-decoration: none; color: var(--primary); background: white; cursor: pointer; }
        .form-card, .zones-card { background: rgba(255,255,255,0.95); padding: 24px; border-radius: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group input, .form-group select { width: 100%; padding: 12px; border: 2px solid var(--border); border-radius: 12px; }
        .zone-item { padding: 15px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .priority-high { color: var(--danger); font-weight: bold; }
        .priority-medium { color: #e9a23b; }
        .priority-low { color: var(--primary); }
        .site-footer { background: #0F2B23; color: #ccc; padding: 40px 0; margin-top: 60px; text-align: center; }
        .success-message { background: #d4edda; color: #155724; padding: 12px; border-radius: 12px; margin-bottom: 20px; }
        @media (max-width: 768px) { .nav-menu { display: none; } .hamburger { display: block; } }
    </style>
</head>
<body>
    <header class="site-header">
        <div class="container nav-container">
            <div class="logo"><i class="fas fa-paw"></i> WildGuard Admin</div>
            <nav>
                <ul class="nav-menu">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="workers.php">Workers</a></li>
                    <li><a href="manage-locations.php" class="active">Manage Locations</a></li>
                    <li><a href="reports.php">Reports</a></li>
                    <li><a href="analytics.php">Analytics</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container" style="padding: 40px 0;">
        <h1><i class="fas fa-map-marked-alt"></i> Habitat Impact Zones</h1>
        <p>Manage wildlife habitat zones, track acreage loss, and set priority levels.</p>

        <?php if (isset($success)): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px; margin-top: 30px;">
            <div class="form-card">
                <h3><i class="fas fa-plus-circle"></i> Add New Zone</h3>
                <form method="POST">
                    <div class="form-group">
                        <input type="text" name="zone_name" placeholder="Zone Name" required>
                    </div>
                    <div class="form-group">
                        <input type="number" step="0.1" name="acres_lost" placeholder="Acres Lost" required>
                    </div>
                    <div class="form-group">
                        <input type="text" name="species_affected" placeholder="Affected Species (comma separated)">
                    </div>
                    <div class="form-group">
                        <select name="priority_level">
                            <option value="1">🔴 High Priority</option>
                            <option value="2">🟡 Medium Priority</option>
                            <option value="3">🟢 Low Priority</option>
                        </select>
                    </div>
                    <button type="submit" name="add_zone" class="btn-primary" style="width: 100%;">Add Zone</button>
                </form>
            </div>

            <div class="zones-card">
                <h3><i class="fas fa-list"></i> Existing Zones</h3>
                <div id="zonesList">
                    <?php foreach ($zones as $zone): ?>
                        <div class="zone-item">
                            <div>
                                <strong><?php echo htmlspecialchars($zone['zone_name']); ?></strong><br>
                                <small><?php echo number_format($zone['acres_lost'], 1); ?> acres lost | 
                                Species: <?php echo htmlspecialchars($zone['species_affected'] ?: 'Various'); ?></small>
                            </div>
                            <div>
                                <span class="priority-<?php echo $zone['priority_level'] == 1 ? 'high' : ($zone['priority_level'] == 2 ? 'medium' : 'low'); ?>">
                                    <?php echo $zone['priority_level'] == 1 ? '🔴 High' : ($zone['priority_level'] == 2 ? '🟡 Medium' : '🟢 Low'); ?>
                                </span>
                                <a href="?delete=<?php echo $zone['id']; ?>" class="btn-outline" style="margin-left: 10px;" onclick="return confirm('Delete this zone?')">Delete</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container"><p>&copy; 2026 WildGuard — Urban Wildlife Intelligence</p></div>
    </footer>

    <script>
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        if(hamburger) {
            hamburger.addEventListener('click', () => {
                if(navMenu.style.display === 'flex') navMenu.style.display = 'none';
                else {
                    navMenu.style.display = 'flex';
                    navMenu.style.flexDirection = 'column';
                    navMenu.style.position = 'absolute';
                    navMenu.style.top = '70px';
                    navMenu.style.left = '0';
                    navMenu.style.width = '100%';
                    navMenu.style.backgroundColor = 'white';
                    navMenu.style.padding = '20px';
                    navMenu.style.zIndex = '999';
                }
            });
        }
    </script>
</body>
</html>