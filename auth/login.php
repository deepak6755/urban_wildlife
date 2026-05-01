<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    switch($_SESSION['user_role']) {
        case 'admin':
            header('Location: ../admin/dashboard.php');
            break;
        case 'worker':
            header('Location: ../worker/dashboard.php');
            break;
        default:
            header('Location: ../user/dashboard.php');
    }
    exit();
}

require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password';
    } else {
        $stmt = $pdo->prepare("SELECT id, full_name, email, password_hash, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_email'] = $user['email'];
            
            // Redirect based on role
            switch($user['role']) {
                case 'admin':
                    header('Location: ../admin/dashboard.php');
                    break;
                case 'worker':
                    header('Location: ../worker/dashboard.php');
                    break;
                default:
                    header('Location: ../user/dashboard.php');
            }
            exit();
        } else {
            $error = 'Invalid email or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - WildGuard</title>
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
            background: linear-gradient(135deg, #1B4332, #2D6A4F, #40916C);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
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
            opacity: 0.15;
            pointer-events: none;
        }
        
        .auth-container {
            max-width: 450px;
            margin: 20px;
            width: 100%;
            position: relative;
            z-index: 1;
        }
        
        .auth-card {
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 32px;
            box-shadow: var(--shadow);
            border: 1px solid rgba(45, 106, 79, 0.2);
        }
        
        .logo {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 30px;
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
        }
        
        h2 {
            text-align: center;
            color: var(--primary-dark);
            margin-bottom: 30px;
            font-size: 1.8rem;
        }
        
        .error-msg {
            background: rgba(239, 71, 111, 0.15);
            color: var(--danger);
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: <?php echo empty($error) ? 'none' : 'flex'; ?>;
            align-items: center;
            gap: 10px;
            font-size: 0.9rem;
        }
        
        .input-group {
            margin-bottom: 20px;
        }
        
        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }
        
        .input-group label i {
            color: var(--primary);
            width: 24px;
        }
        
        .input-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid var(--border);
            border-radius: 16px;
            font-size: 1rem;
            transition: var(--transition);
            background: rgba(248, 249, 250, 0.9);
        }
        
        .input-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(45, 106, 79, 0.1);
            background: white;
        }
        
        .btn-login {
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
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(45, 106, 79, 0.3);
        }
        
        .demo-credentials {
            margin-top: 20px;
            padding: 15px;
            background: rgba(248, 249, 250, 0.9);
            border-radius: 16px;
            font-size: 0.85rem;
            border-left: 4px solid var(--primary);
        }
        
        .demo-credentials strong {
            color: var(--primary);
        }
        
        .demo-credentials p {
            margin: 5px 0;
            font-family: monospace;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .demo-credentials p:hover {
            background: rgba(45, 106, 79, 0.1);
            padding-left: 8px;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
        }
        
        .register-link a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 480px) {
            .auth-card {
                padding: 30px 20px;
            }
            .logo {
                font-size: 1.5rem;
            }
            h2 {
                font-size: 1.5rem;
            }
        }
    </style>
    <script>
        function fillCredentials(email, password) {
            document.querySelector('input[name="email"]').value = email;
            document.querySelector('input[name="password"]').value = password;
        }
    </script>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="logo">
                <i class="fas fa-paw"></i> WildGuard
            </div>
            <h2>Welcome Back</h2>
            
            <?php if (!empty($error)): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?php echo htmlspecialchars($error); ?></span>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="input-group">
                    <label><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>
                <div class="input-group">
                    <label><i class="fas fa-lock"></i> Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Sign In
                </button>
            </form>
            
            <div class="demo-credentials">
                <strong><i class="fas fa-info-circle"></i> Demo Credentials (click to auto-fill):</strong>
                <p onclick="fillCredentials('admin@wildguard.org', 'admin123')">📧 Admin: admin@wildguard.org / admin123</p>
                <p onclick="fillCredentials('worker@wildguard.org', 'worker123')">👷 Worker: worker@wildguard.org / worker123</p>
                <p onclick="fillCredentials('citizen@example.com', 'citizen123')">👤 Citizen: citizen@example.com / citizen123</p>
            </div>
            
            <div class="register-link">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>
</body>
</html>