<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'worker' && $user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

$task_id = $_GET['id'] ?? 0;
$task = null;
$success = '';
$error = '';

// Get task details
if ($task_id) {
    $stmt = $pdo->prepare("SELECT * FROM wildlife_reports WHERE id = ?");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? 'pending';
    $completion_notes = trim($_POST['completion_notes'] ?? '');
    $task_id = $_POST['task_id'] ?? 0;
    
    if ($task_id) {
        $stmt = $pdo->prepare("UPDATE wildlife_reports SET status = ?, completion_notes = ?, updated_at = NOW() WHERE id = ?");
        if ($stmt->execute([$status, $completion_notes, $task_id])) {
            $success = 'Task updated successfully!';
            // Refresh task data
            $stmt = $pdo->prepare("SELECT * FROM wildlife_reports WHERE id = ?");
            $stmt->execute([$task_id]);
            $task = $stmt->fetch();
        } else {
            $error = 'Failed to update task. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Task - WildGuard Worker</title>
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
            --danger: #E76F51;
            --success: #06D6A0;
            --light: #F8F9FA;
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

        .update-form {
            max-width: 700px;
            margin: 40px auto;
            background: rgba(255, 255, 255, 0.96);
            padding: 40px;
            border-radius: 32px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(5px);
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark);
        }

        .form-group select, .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-family: inherit;
            font-size: 1rem;
            transition: var(--transition);
        }

        .form-group select:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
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
            .update-form {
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
                    <li><a href="update.php" class="active">Update Task</a></li>
                    <li><a href="upload.php">Upload Evidence</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="update-form">
            <h2><i class="fas fa-edit"></i> Task Update</h2>
            
            <?php if ($task): ?>
                <p style="margin: 15px 0; padding: 10px; background: var(--light); border-radius: 12px;">
                    <strong>Task:</strong> <?php echo htmlspecialchars($task['title']); ?><br>
                    <strong>Location:</strong> <?php echo htmlspecialchars($task['address']); ?><br>
                    <strong>Current Status:</strong> <?php echo ucfirst($task['status']); ?>
                </p>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="task_id" value="<?php echo $task_id; ?>">
                
                <div class="form-group">
                    <label><i class="fas fa-tasks"></i> Status</label>
                    <select name="status">
                        <option value="pending" <?php echo ($task['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                        <option value="assigned" <?php echo ($task['status'] ?? '') == 'assigned' ? 'selected' : ''; ?>>📌 Assigned</option>
                        <option value="in_progress" <?php echo ($task['status'] ?? '') == 'in_progress' ? 'selected' : ''; ?>>🔄 In Progress</option>
                        <option value="resolved" <?php echo ($task['status'] ?? '') == 'resolved' ? 'selected' : ''; ?>>✅ Completed / Resolved</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-sticky-note"></i> Field Notes / Completion Notes</label>
                    <textarea name="completion_notes" rows="5" placeholder="Describe actions taken, animal condition, or additional needs..."><?php echo htmlspecialchars($task['completion_notes'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Submit Update</button>
            </form>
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