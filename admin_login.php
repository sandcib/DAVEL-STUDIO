<?php
// broker/admin_login.php - Admin Authentication
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/file_helper.php';

init_broker_session();

// If already configured and logged in
if (is_broker_admin()) {
    header('Location: admin.php');
    exit;
}

$configFile = __DIR__ . '/data/config.json';
$config = load_json($configFile);

$isSetup = false;
if (!$config || empty($config['admin_username'])) {
    $isSetup = true;
}

$isReset = isset($_GET['reset']) && $_GET['reset'] === '1';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } else {
        if ($isSetup) {
            if ($password !== $confirmPassword) {
                $error = 'รหัสผ่านไม่ตรงกัน กรุณากรอกใหม่';
            } else {
                $config = $config ?: [];
                $config['admin_username'] = strtolower($username);
                $config['admin_password_hash'] = password_hash($password, PASSWORD_BCRYPT);
                save_json($configFile, $config);
                
                $_SESSION['broker_admin'] = true;
                header('Location: admin.php');
                exit;
            }
        } else {
            if (strtolower($username) === $config['admin_username'] && password_verify($password, $config['admin_password_hash'])) {
                $_SESSION['broker_admin'] = true;
                header('Location: admin.php');
                exit;
            } else {
                $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isSetup ? 'สร้างบัญชีผู้ดูแลระบบ' : 'เข้าสู่ระบบผู้ดูแล' ?> — Broker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --bg-primary: #0a0e17;
            --bg-card: rgba(17, 24, 39, 0.75);
            --bg-input: rgba(15, 23, 42, 0.8);
            --border-subtle: rgba(99, 102, 241, 0.15);
            --accent-primary: #818cf8;
            --accent-secondary: #6366f1;
            --accent-gradient: linear-gradient(135deg, #818cf8, #6366f1, #4f46e5);
            --accent-glow: rgba(99, 102, 241, 0.25);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --danger: #f87171;
            --success: #34d399;
            --radius-md: 12px;
            --radius-lg: 16px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', 'Noto Sans Thai', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            overflow: hidden;
        }

        /* Animated background */
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.18;
            z-index: 0;
            animation: floatOrb 20s ease-in-out infinite;
        }
        body::before {
            width: 500px; height: 500px;
            background: var(--accent-secondary);
            top: -150px; right: -100px;
        }
        body::after {
            width: 400px; height: 400px;
            background: #7c3aed;
            bottom: -100px; left: -100px;
            animation-delay: -10s;
        }

        @keyframes floatOrb {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(30px, -25px) scale(1.05); }
            66% { transform: translate(-15px, 15px) scale(0.95); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-8px); }
            40% { transform: translateX(8px); }
            60% { transform: translateX(-5px); }
            80% { transform: translateX(5px); }
        }

        .login-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 420px;
            padding: 0 1rem;
            animation: fadeInUp 0.7s ease-out;
        }

        .login-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px) saturate(1.4);
            -webkit-backdrop-filter: blur(20px) saturate(1.4);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            padding: 2.5rem 2rem;
            box-shadow: 0 8px 40px rgba(0,0,0,0.5), 0 0 60px rgba(99,102,241,0.08);
        }

        .login-icon {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .login-icon .icon-circle {
            width: 64px; height: 64px;
            border-radius: 50%;
            background: var(--accent-gradient);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            color: #fff;
            box-shadow: 0 0 30px var(--accent-glow);
        }

        .login-title {
            text-align: center;
            font-weight: 800;
            font-size: 1.3rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.4rem;
        }

        .login-subtitle {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.82rem;
            margin-bottom: 1.5rem;
        }

        .reset-banner {
            background: rgba(52, 211, 153, 0.1);
            border: 1px solid rgba(52, 211, 153, 0.3);
            border-radius: var(--radius-md);
            padding: 0.8rem 1rem;
            margin-bottom: 1.25rem;
            color: var(--success);
            font-size: 0.82rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .error-box {
            background: rgba(248, 113, 113, 0.1);
            border: 1px solid rgba(248, 113, 113, 0.3);
            border-radius: var(--radius-md);
            padding: 0.8rem 1rem;
            margin-bottom: 1.25rem;
            color: var(--danger);
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
            animation: shake 0.5s ease-out;
        }

        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.35rem;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.82rem;
        }
        .form-group input {
            width: 100%;
            padding: 0.7rem 1rem;
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            font-family: inherit;
            transition: all 0.3s ease;
            outline: none;
        }
        .form-group input:focus {
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }
        .form-group input::placeholder {
            color: var(--text-muted);
        }

        .btn-submit {
            width: 100%;
            padding: 0.75rem;
            background: var(--accent-gradient);
            color: #fff;
            border: none;
            border-radius: var(--radius-md);
            font-weight: 700;
            font-size: 0.95rem;
            font-family: inherit;
            cursor: pointer;
            margin-top: 0.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .btn-submit::before {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s;
        }
        .btn-submit:hover::before { left: 100%; }
        .btn-submit:hover {
            box-shadow: 0 0 30px var(--accent-glow);
            transform: translateY(-2px);
        }
        .btn-submit:active {
            transform: translateY(0);
        }

        .footer-text {
            text-align: center;
            color: var(--text-muted);
            font-size: 0.72rem;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-icon">
                <div class="icon-circle">
                    <i class="bi bi-<?= $isSetup ? 'person-plus-fill' : 'shield-lock-fill' ?>"></i>
                </div>
            </div>

            <div class="login-title">
                <?= $isSetup ? 'สร้างบัญชีผู้ดูแลระบบ' : 'เข้าสู่ระบบผู้ดูแล' ?>
            </div>
            <div class="login-subtitle">
                <?= $isSetup ? 'กรุณาตั้งชื่อผู้ใช้และรหัสผ่านสำหรับผู้ดูแลระบบ' : 'กรอกข้อมูลเพื่อเข้าสู่แผงควบคุม' ?>
            </div>

            <?php if ($isReset && $isSetup): ?>
                <div class="reset-banner">
                    <i class="bi bi-check-circle-fill"></i>
                    รีเซ็ตสำเร็จ! กรุณาสร้างบัญชีผู้ดูแลระบบใหม่
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-box">
                    <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label><i class="bi bi-person"></i> ชื่อผู้ใช้</label>
                    <input type="text" name="username" required placeholder="กรอกชื่อผู้ใช้" autocomplete="username">
                </div>
                <div class="form-group">
                    <label><i class="bi bi-key"></i> รหัสผ่าน</label>
                    <input type="password" name="password" required placeholder="กรอกรหัสผ่าน" autocomplete="<?= $isSetup ? 'new-password' : 'current-password' ?>">
                </div>
                <?php if ($isSetup): ?>
                <div class="form-group">
                    <label><i class="bi bi-key-fill"></i> ยืนยันรหัสผ่าน</label>
                    <input type="password" name="confirm_password" required placeholder="กรอกรหัสผ่านอีกครั้ง" autocomplete="new-password">
                </div>
                <?php endif; ?>
                <button type="submit" class="btn-submit">
                    <i class="bi bi-<?= $isSetup ? 'plus-circle' : 'box-arrow-in-right' ?>"></i>
                    <?= $isSetup ? 'สร้างบัญชี' : 'เข้าสู่ระบบ' ?>
                </button>
            </form>

            <div class="footer-text">
                Broker Admin Panel • <?= date('Y') ?>
            </div>
        </div>
    </div>
</body>
</html>
