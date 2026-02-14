<?php
require_once 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $shop_name = trim($_POST['shop_name']);
    $username = trim($_POST['username']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (empty($shop_name) || empty($username) || empty($password)) {
        $error = "Shop name, username, and password are required";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords don't match";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters";
    } else {
        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = "Username already exists";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $conn->prepare("INSERT INTO users (shop_name, username, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $shop_name, $username, $phone, $hashed_password);
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                
                // Create default categories if the table exists
                $table_check = $conn->query("SHOW TABLES LIKE 'categories'");
                if ($table_check->num_rows > 0) {
                    $default_categories = [
                        ['name' => 'Groceries', 'color' => '#10B981'],
                        ['name' => 'Electronics', 'color' => '#3B82F6'],
                        ['name' => 'Clothing', 'color' => '#8B5CF6'],
                        ['name' => 'Beverages', 'color' => '#F59E0B'],
                        ['name' => 'Others', 'color' => '#6B7280']
                    ];
                    
                    $cat_stmt = $conn->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
                    foreach ($default_categories as $category) {
                        $cat_stmt->bind_param("iss", $user_id, $category['name'], $category['color']);
                        $cat_stmt->execute();
                    }
                }
                
                $success = "Account created successfully! Redirecting to login...";
                header("refresh:2;url=index.php");
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - ByaparDesk</title>
    <style>
        :root[data-theme="light"] {
            --bg-page: #fafbfc;
            --bg-card: rgba(255, 255, 255, 0.95);
            --bg-accent: #f6f8fa;
            --text-primary: #1a1f36;
            --text-secondary: #697386;
            --text-tertiary: #8792a2;
            --border-color: rgba(227, 232, 238, 0.8);
            --border-focus: #5469d4;
            --shadow-lg: 0 20px 60px rgba(50, 50, 93, 0.25);
            --primary: #5469d4;
            --primary-hover: #4355c6;
            --primary-light: #eef1ff;
            --success-bg: rgba(16, 185, 129, 0.12);
            --success-color: #059669;
            --success-border: rgba(16, 185, 129, 0.3);
            --error-bg: rgba(255, 59, 48, 0.12);
            --error-color: #ff3b30;
            --error-border: rgba(255, 59, 48, 0.3);
            --gradient-1: #667eea;
            --gradient-2: #764ba2;
            --gradient-3: #f093fb;
        }

        :root[data-theme="dark"] {
            --bg-page: #0a0e27;
            --bg-card: rgba(21, 25, 52, 0.95);
            --bg-accent: #1a1f3a;
            --text-primary: #f7fafc;
            --text-secondary: #a0aec0;
            --text-tertiary: #718096;
            --border-color: rgba(45, 55, 72, 0.8);
            --border-focus: #667eea;
            --shadow-lg: 0 20px 60px rgba(0, 0, 0, 0.6);
            --primary: #667eea;
            --primary-hover: #7c8cf0;
            --primary-light: rgba(102, 126, 234, 0.15);
            --success-bg: rgba(48, 209, 88, 0.18);
            --success-color: #30d158;
            --success-border: rgba(48, 209, 88, 0.4);
            --error-bg: rgba(255, 69, 58, 0.18);
            --error-color: #ff453a;
            --error-border: rgba(255, 69, 58, 0.4);
            --gradient-1: #667eea;
            --gradient-2: #764ba2;
            --gradient-3: #f093fb;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', Roboto, sans-serif;
            background: var(--bg-page);
            color: var(--text-primary);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Custom Minimal Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: rgba(102, 126, 234, 0.3);
            border-radius: 10px;
            transition: background 0.3s ease;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: rgba(102, 126, 234, 0.5);
        }

        [data-theme="dark"] ::-webkit-scrollbar-thumb {
            background: rgba(102, 126, 234, 0.4);
        }

        [data-theme="dark"] ::-webkit-scrollbar-thumb:hover {
            background: rgba(102, 126, 234, 0.6);
        }

        /* Firefox */
        * {
            scrollbar-width: thin;
            scrollbar-color: rgba(102, 126, 234, 0.3) transparent;
        }

        [data-theme="dark"] * {
            scrollbar-color: rgba(102, 126, 234, 0.4) transparent;
        }

        /* Animated Gradient Mesh Background */
        .gradient-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            opacity: 0.15;
        }

        [data-theme="dark"] .gradient-bg {
            opacity: 0.25;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Interactive Particle Network */
        #particle-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        /* Floating Orbs */
        .orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(60px);
            opacity: 0.6;
            animation: float-orb 20s ease-in-out infinite;
            pointer-events: none;
            z-index: 0;
        }

        .orb-1 {
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(102, 126, 234, 0.4) 0%, transparent 70%);
            top: -10%;
            left: -10%;
            animation-delay: 0s;
        }

        .orb-2 {
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, rgba(118, 75, 162, 0.4) 0%, transparent 70%);
            bottom: -10%;
            right: -10%;
            animation-delay: 5s;
        }

        .orb-3 {
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(240, 147, 251, 0.3) 0%, transparent 70%);
            top: 40%;
            right: 10%;
            animation-delay: 10s;
        }

        @keyframes float-orb {
            0%, 100% {
                transform: translate(0, 0) scale(1);
            }
            25% {
                transform: translate(30px, -30px) scale(1.1);
            }
            50% {
                transform: translate(-20px, 20px) scale(0.9);
            }
            75% {
                transform: translate(20px, 30px) scale(1.05);
            }
        }

        /* Glowing Grid */
        .grid-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: 
                linear-gradient(rgba(102, 126, 234, 0.03) 1px, transparent 1px),
                linear-gradient(90deg, rgba(102, 126, 234, 0.03) 1px, transparent 1px);
            background-size: 60px 60px;
            z-index: 0;
            pointer-events: none;
            animation: gridPulse 4s ease-in-out infinite;
        }

        @keyframes gridPulse {
            0%, 100% { opacity: 0.3; }
            50% { opacity: 0.6; }
        }

        /* Main Container */
        .register-container {
            width: 100%;
            max-width: 520px;
            position: relative;
            z-index: 10;
        }

        /* Theme Toggle */
        .theme-toggle {
            position: fixed;
            top: 28px;
            right: 28px;
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border: 2px solid var(--border-color);
            width: 52px;
            height: 52px;
            border-radius: 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 100;
        }

        .theme-toggle:hover {
            transform: translateY(-4px) scale(1.05);
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.3);
            border-color: var(--primary);
        }

        .theme-toggle svg {
            width: 22px;
            height: 22px;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }

        .theme-icon {
            position: absolute;
            transition: opacity 0.3s ease, transform 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        }

        .theme-icon.hidden {
            opacity: 0;
            transform: rotate(180deg) scale(0.3);
        }

        /* Logo */
        .logo {
            text-align: center;
            margin-bottom: 48px;
            animation: fadeInDown 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo-icon {
            width: 96px;
            height: 96px;
            background: linear-gradient(135deg, var(--gradient-1) 0%, var(--gradient-2) 50%, var(--gradient-3) 100%);
            border-radius: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 24px;
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
            position: relative;
            animation: float-logo 8s ease-in-out infinite, glow-pulse 3s ease-in-out infinite;
            transform-style: preserve-3d;
        }

        @keyframes float-logo {
            0%, 100% { transform: translateY(0px) rotateY(0deg); }
            50% { transform: translateY(-15px) rotateY(10deg); }
        }

        @keyframes glow-pulse {
            0%, 100% {
                box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
            }
            50% {
                box-shadow: 0 25px 80px rgba(118, 75, 162, 0.6);
            }
        }

        .logo-icon::before {
            content: '';
            position: absolute;
            inset: -3px;
            background: linear-gradient(135deg, var(--gradient-1), var(--gradient-2), var(--gradient-3));
            border-radius: 31px;
            opacity: 0;
            filter: blur(20px);
            transition: opacity 0.4s ease;
            z-index: -1;
        }

        .logo-icon:hover::before {
            opacity: 0.8;
        }

        .logo-icon svg {
            width: 52px;
            height: 52px;
            color: white;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.2));
        }

        .logo h1 {
            font-size: 40px;
            font-weight: 900;
            letter-spacing: -1.5px;
            margin-bottom: 12px;
            background: linear-gradient(135deg, var(--gradient-1) 0%, var(--gradient-2) 50%, var(--gradient-3) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: shimmer 3s ease-in-out infinite;
            background-size: 200% auto;
        }

        @keyframes shimmer {
            0% { background-position: 0% center; }
            50% { background-position: 100% center; }
            100% { background-position: 0% center; }
        }

        .logo p {
            font-size: 16px;
            color: var(--text-secondary);
            font-weight: 600;
        }

        /* Card */
        .register-card {
            background: var(--bg-card);
            backdrop-filter: blur(40px);
            border: 2px solid var(--border-color);
            border-radius: 28px;
            padding: 48px 44px;
            box-shadow: var(--shadow-lg);
            animation: fadeInUp 0.9s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            transform-style: preserve-3d;
        }

        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--gradient-1) 0%, var(--gradient-2) 50%, var(--gradient-3) 100%);
            background-size: 200% auto;
            animation: shimmer 3s ease-in-out infinite;
        }

        .register-card::after {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: 28px;
            padding: 2px;
            background: linear-gradient(135deg, 
                rgba(102, 126, 234, 0.1), 
                rgba(118, 75, 162, 0.1), 
                rgba(240, 147, 251, 0.1));
            -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite: xor;
            mask-composite: exclude;
            pointer-events: none;
            opacity: 0.5;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(40px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .card-title {
            font-size: 30px;
            font-weight: 800;
            letter-spacing: -0.8px;
            margin-bottom: 10px;
            text-align: center;
            color: var(--text-primary);
        }

        .card-subtitle {
            font-size: 15px;
            color: var(--text-secondary);
            text-align: center;
            margin-bottom: 36px;
            font-weight: 500;
        }

        /* Alert */
        .alert {
            padding: 16px 20px;
            border-radius: 16px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            backdrop-filter: blur(10px);
        }

        .alert-error {
            background: var(--error-bg);
            color: var(--error-color);
            border: 2px solid var(--error-border);
            animation: shake 0.6s cubic-bezier(0.36, 0.07, 0.19, 0.97);
        }

        .alert-success {
            background: var(--success-bg);
            color: var(--success-color);
            border: 2px solid var(--success-border);
        }

        .alert svg {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-8px); }
            20%, 40%, 60%, 80% { transform: translateX(8px); }
        }

        /* Form */
        .form-group {
            margin-bottom: 24px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            color: var(--text-tertiary);
            transition: all 0.3s ease;
            z-index: 1;
        }

        .form-input:focus ~ .input-icon {
            color: var(--primary);
            transform: translateY(-50%) scale(1.1);
        }

        .form-input {
            width: 100%;
            padding: 18px 18px 18px 52px;
            font-size: 16px;
            font-family: inherit;
            background: var(--bg-accent);
            border: 2px solid var(--border-color);
            border-radius: 16px;
            color: var(--text-primary);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            font-weight: 500;
        }

        .form-input:hover {
            border-color: var(--text-secondary);
            transform: translateY(-2px);
        }

        .form-input:focus {
            outline: none;
            border-color: var(--border-focus);
            background: var(--bg-card);
            box-shadow: 0 0 0 4px var(--primary-light), 0 8px 20px rgba(84, 105, 212, 0.15);
            transform: translateY(-2px);
        }

        .form-input::placeholder {
            color: var(--text-tertiary);
            font-weight: 400;
        }

        .form-help {
            font-size: 12px;
            color: var(--text-tertiary);
            margin-top: 8px;
            margin-left: 16px;
            font-weight: 500;
        }

        /* Button */
        .btn-submit {
            width: 100%;
            padding: 18px;
            font-size: 16px;
            font-weight: 700;
            background: linear-gradient(135deg, var(--gradient-1) 0%, var(--gradient-2) 50%, var(--gradient-3) 100%);
            background-size: 200% auto;
            color: white;
            border: none;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 12px;
            font-family: inherit;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
        }

        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.4), transparent);
            transition: left 0.6s ease;
        }

        .btn-submit:hover {
            background-position: right center;
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.6);
        }

        .btn-submit:hover::before {
            left: 100%;
        }

        .btn-submit:active {
            transform: translateY(-1px) scale(0.98);
        }

        .register-footer {
            text-align: center;
            margin-top: 32px;
            padding-top: 28px;
            border-top: 2px solid var(--border-color);
        }

        .register-footer p {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .register-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            margin-left: 6px;
            transition: all 0.3s ease;
        }

        .register-footer a:hover {
            color: var(--primary-hover);
            text-decoration: underline;
        }

        .bottom-text {
            text-align: center;
            margin-top: 28px;
            font-size: 13px;
            color: var(--text-tertiary);
            font-weight: 500;
        }

        @media (max-width: 480px) {
            .register-card {
                padding: 36px 28px;
            }

            .logo h1 {
                font-size: 34px;
            }

            .orb {
                transform: scale(0.7);
            }

            .theme-toggle {
                top: 20px;
                right: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Elements -->
    <div class="gradient-bg"></div>
    <div class="grid-overlay"></div>
    <canvas id="particle-canvas"></canvas>
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <!-- Theme Toggle -->
    <button class="theme-toggle" onclick="toggleTheme()" aria-label="Toggle theme">
        <svg class="theme-icon sun-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
        </svg>
        <svg class="theme-icon moon-icon hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
        </svg>
    </button>

    <div class="register-container">
        <div class="logo">
            <div class="logo-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                </svg>
            </div>
            <h1>ByaparDesk</h1>
            <p>Start your journey today</p>
        </div>

        <div class="register-card">
            <h2 class="card-title">Create account</h2>
            <p class="card-subtitle">Fill in your details to get started</p>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"/>
                    </svg>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <svg fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"/>
                    </svg>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Shop Name</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                        <input type="text" name="shop_name" class="form-input" placeholder="e.g., Sharma General Store" required autofocus value="<?php echo isset($_POST['shop_name']) ? htmlspecialchars($_POST['shop_name']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                        </svg>
                        <input type="text" name="username" class="form-input" placeholder="Choose a username" required value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                    <div class="form-help">You'll use this to sign in</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Phone Number (Optional)</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                        </svg>
                        <input type="tel" name="phone" class="form-input" placeholder="e.g., 9800000000" value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                        <input type="password" name="password" class="form-input" placeholder="At least 6 characters" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Confirm Password</label>
                    <div class="input-wrapper">
                        <svg class="input-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <input type="password" name="confirm_password" class="form-input" placeholder="Re-enter your password" required>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Create Account</button>
            </form>

            <div class="register-footer">
                <p>
                    Already have an account?
                    <a href="index.php">Sign in</a>
                </p>
            </div>
        </div>

        <p class="bottom-text">
            © <?php echo date('Y'); ?> ByaparDesk. All rights reserved.
        </p>
    </div>

    <script>
        // Particle Network Canvas
        const canvas = document.getElementById('particle-canvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        let mouse = { x: null, y: null, radius: 150 };
        let theme = 'light';

        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;

        window.addEventListener('resize', () => {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
            init();
        });

        window.addEventListener('mousemove', (e) => {
            mouse.x = e.x;
            mouse.y = e.y;
        });

        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.size = Math.random() * 3 + 1;
                this.speedX = Math.random() * 2 - 1;
                this.speedY = Math.random() * 2 - 1;
                this.color = theme === 'dark' 
                    ? `rgba(102, 126, 234, ${Math.random() * 0.5 + 0.3})`
                    : `rgba(102, 126, 234, ${Math.random() * 0.3 + 0.2})`;
            }

            update() {
                this.x += this.speedX;
                this.y += this.speedY;

                if (this.x > canvas.width || this.x < 0) this.speedX *= -1;
                if (this.y > canvas.height || this.y < 0) this.speedY *= -1;

                // Mouse interaction
                let dx = mouse.x - this.x;
                let dy = mouse.y - this.y;
                let distance = Math.sqrt(dx * dx + dy * dy);

                if (distance < mouse.radius) {
                    let forceX = dx / distance;
                    let forceY = dy / distance;
                    let force = (mouse.radius - distance) / mouse.radius;
                    
                    this.x -= forceX * force * 3;
                    this.y -= forceY * force * 3;
                }
            }

            draw() {
                ctx.fillStyle = this.color;
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                ctx.fill();
            }
        }

        function init() {
            particles = [];
            const numberOfParticles = Math.min((canvas.width * canvas.height) / 9000, 100);
            
            for (let i = 0; i < numberOfParticles; i++) {
                particles.push(new Particle());
            }
        }

        function connect() {
            for (let a = 0; a < particles.length; a++) {
                for (let b = a; b < particles.length; b++) {
                    let dx = particles[a].x - particles[b].x;
                    let dy = particles[a].y - particles[b].y;
                    let distance = Math.sqrt(dx * dx + dy * dy);

                    if (distance < 120) {
                        let opacity = (1 - distance / 120) * 0.5;
                        ctx.strokeStyle = theme === 'dark'
                            ? `rgba(102, 126, 234, ${opacity})`
                            : `rgba(102, 126, 234, ${opacity * 0.5})`;
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(particles[a].x, particles[a].y);
                        ctx.lineTo(particles[b].x, particles[b].y);
                        ctx.stroke();
                    }
                }
            }
        }

        function animate() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            for (let particle of particles) {
                particle.update();
                particle.draw();
            }
            
            connect();
            requestAnimationFrame(animate);
        }

        init();
        animate();

        // Theme Toggle
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-theme');
            const newTheme = currentTheme === 'light' ? 'dark' : 'light';
            
            html.setAttribute('data-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            theme = newTheme;
            
            document.querySelector('.sun-icon').classList.toggle('hidden');
            document.querySelector('.moon-icon').classList.toggle('hidden');
            
            init(); // Reinitialize particles with new theme colors
        }

        // Load theme
        window.addEventListener('DOMContentLoaded', () => {
            const savedTheme = localStorage.getItem('theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            theme = savedTheme;
            
            if (savedTheme === 'dark') {
                document.querySelector('.sun-icon').classList.add('hidden');
                document.querySelector('.moon-icon').classList.remove('hidden');
            }
        });
    </script>
</body>
</html>