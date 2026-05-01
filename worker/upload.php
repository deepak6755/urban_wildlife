<?php
require_once '../auth/db.php';

if (!isLoggedIn()) {
    redirect('../auth/login.php');
}

$user = getCurrentUser($pdo);
if ($user['role'] !== 'worker' && $user['role'] !== 'admin') {
    redirect('../user/dashboard.php');
}

// Create uploads directory if not exists
$upload_dir = '../uploads/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$success = '';
$error = '';

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['evidence'])) {
    $task_id = $_POST['task_id'] ?? 0;
    $files = $_FILES['evidence'];
    
    for ($i = 0; $i < count($files['name']); $i++) {
        if ($files['error'][$i] === 0) {
            $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $files['name'][$i]);
            $destination = $upload_dir . $filename;
            
            if (move_uploaded_file($files['tmp_name'][$i], $destination)) {
                // Save to database
                $stmt = $pdo->prepare("INSERT INTO report_images (report_id, image_url) VALUES (?, ?)");
                $stmt->execute([$task_id, 'uploads/' . $filename]);
                $success = 'Files uploaded successfully!';
            } else {
                $error = 'Failed to upload some files.';
            }
        }
    }
}

// Get tasks for dropdown
$stmt = $pdo->prepare("SELECT id, title FROM wildlife_reports WHERE assigned_worker_id = ? OR status = 'pending' ORDER BY created_at DESC");
$stmt->execute([$user['id']]);
$tasks = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Evidence - WildGuard Worker</title>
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

        .upload-container {
            max-width: 700px;
            margin: 40px auto;
        }

        .upload-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(5px);
            padding: 40px;
            border-radius: 32px;
            box-shadow: var(--shadow);
        }

        .upload-area {
            border: 3px dashed var(--border);
            border-radius: 32px;
            padding: 60px;
            text-align: center;
            margin: 20px 0;
            cursor: pointer;
            transition: var(--transition);
        }

        .upload-area:hover {
            border-color: var(--primary);
            background: var(--light);
        }

        .upload-area i {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: 15px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group select {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 1rem;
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
            .upload-card {
                margin: 20px;
                padding: 24px;
            }
            .upload-area {
                padding: 30px;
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
                    <li><a href="update.php">Update Task</a></li>
                    <li><a href="upload.php" class="active">Upload Evidence</a></li>
                    <li><a href="profile.php">Profile</a></li>
                    <li><a href="../auth/logout.php" class="btn-logout">Logout</a></li>
                </ul>
                <div class="hamburger"><i class="fas fa-bars"></i></div>
            </nav>
        </div>
    </header>

    <div class="container">
        <div class="upload-container">
            <div class="upload-card">
                <h2><i class="fas fa-cloud-upload-alt"></i> Upload Field Evidence</h2>
                <p>Upload photos, videos, or GPS data related to your assigned tasks.</p>

                <?php if ($success): ?>
                    <div class="success-message"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="error-message"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label><i class="fas fa-tasks"></i> Select Task</label>
                        <select name="task_id" required>
                            <option value="">-- Select a task --</option>
                            <?php foreach ($tasks as $task): ?>
                                <option value="<?php echo $task['id']; ?>"><?php echo htmlspecialchars($task['title']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Click or drag & drop files here</p>
                        <small>Supports JPG, PNG, MP4 (max 50MB per file)</small>
                        <input type="file" id="fileInput" name="evidence[]" multiple style="display: none;" onchange="updateFileList()">
                    </div>

                    <div id="fileList" style="margin: 15px 0; font-size: 0.85rem; color: var(--gray);"></div>

                    <button type="submit" class="btn-submit"><i class="fas fa-upload"></i> Submit Evidence</button>
                </form>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="container">
            <p>&copy; 2026 WildGuard — Urban Wildlife Intelligence. All rights reserved.</p>
        </div>
    </footer>

    <script>
        function updateFileList() {
            const input = document.getElementById('fileInput');
            const fileList = document.getElementById('fileList');
            if (input.files.length > 0) {
                let files = Array.from(input.files).map(f => f.name).join(', ');
                fileList.innerHTML = '<i class="fas fa-check-circle" style="color: var(--success);"></i> Selected: ' + files;
            } else {
                fileList.innerHTML = '';
            }
        }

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