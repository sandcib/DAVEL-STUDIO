<?php
// broker/index.php - Storefront Login/Register for Broker's Customers
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/file_helper.php';

init_broker_session();
if (is_broker_user()) {
    header('Location: dashboard.php');
    exit;
}

$config = load_json(__DIR__ . '/data/config.json') ?: [];
// Ensure system is configured
if (empty($config['main_username'])) {
    // Show a beautiful maintenance page instead of plain text
    ?>
    <!DOCTYPE html>
    <html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ระบบกำลังปรับปรุง — System Maintenance</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
        <style>
            :root {
                --bg-primary: #0a0e17;
                --bg-card: rgba(17, 24, 39, 0.75);
                --border-subtle: rgba(99, 102, 241, 0.15);
                --accent-primary: #818cf8;
                --accent-secondary: #6366f1;
                --text-primary: #f1f5f9;
                --text-secondary: #94a3b8;
                --radius-lg: 16px;
            }
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                font-family: 'Inter', 'Noto Sans Thai', sans-serif;
                background: var(--bg-primary);
                color: var(--text-primary);
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                overflow: hidden;
            }
            body::before, body::after {
                content: ''; position: fixed; border-radius: 50%; filter: blur(120px); opacity: 0.15; z-index: 0; animation: floatOrb 20s ease-in-out infinite;
            }
            body::before { width: 500px; height: 500px; background: var(--accent-secondary); top: -150px; left: -100px; }
            body::after { width: 400px; height: 400px; background: #7c3aed; bottom: -100px; right: -100px; animation-delay: -10s; }
            @keyframes floatOrb {
                0%, 100% { transform: translate(0, 0) scale(1); }
                33% { transform: translate(30px, -25px) scale(1.05); }
                66% { transform: translate(-15px, 15px) scale(0.95); }
            }
            @keyframes fadeInUp {
                from { opacity: 0; transform: translateY(30px); }
                to { opacity: 1; transform: translateY(0); }
            }
            @keyframes pulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.8; transform: scale(0.95); }
            }
            .maintenance-card {
                position: relative;
                z-index: 1;
                background: var(--bg-card);
                backdrop-filter: blur(20px) saturate(1.4);
                border: 1px solid var(--border-subtle);
                border-radius: var(--radius-lg);
                padding: 3rem 2.5rem;
                text-align: center;
                max-width: 480px;
                width: 90%;
                box-shadow: 0 20px 60px rgba(0,0,0,0.6), 0 0 40px rgba(99,102,241,0.1);
                animation: fadeInUp 0.8s ease-out;
            }
            .icon-wrapper {
                width: 80px; height: 80px;
                background: rgba(99, 102, 241, 0.1);
                border: 1px solid rgba(99, 102, 241, 0.3);
                border-radius: 50%;
                display: flex; align-items: center; justify-content: center;
                font-size: 2.5rem;
                color: var(--accent-primary);
                margin: 0 auto 1.5rem auto;
                box-shadow: 0 0 30px rgba(99, 102, 241, 0.2);
                animation: pulse 3s infinite ease-in-out;
            }
            h1 {
                font-weight: 800;
                font-size: 1.6rem;
                margin-bottom: 0.8rem;
                background: linear-gradient(135deg, #818cf8, #c084fc);
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
            }
            p {
                color: var(--text-secondary);
                font-size: 0.95rem;
                line-height: 1.6;
                margin-bottom: 1.5rem;
            }
            .admin-link {
                display: inline-block;
                padding: 0.6rem 1.2rem;
                background: rgba(255, 255, 255, 0.05);
                border: 1px solid rgba(255, 255, 255, 0.1);
                border-radius: 8px;
                color: var(--text-secondary);
                text-decoration: none;
                font-size: 0.85rem;
                font-weight: 500;
                transition: all 0.3s;
            }
            .admin-link:hover {
                background: rgba(255, 255, 255, 0.1);
                color: #fff;
            }
        </style>
    </head>
    <body>
        <div class="maintenance-card">
            <div class="icon-wrapper">
                <i class="bi bi-tools"></i>
            </div>
            <h1>ระบบกำลังปรับปรุง</h1>
            <p>ขณะนี้ยังไม่ได้ตั้งค่าการเชื่อมต่อ (Broker not configured)<br>กรุณารอผู้ดูแลระบบดำเนินการตั้งค่าให้เรียบร้อย</p>
            <a href="admin.php" class="admin-link"><i class="bi bi-gear"></i> สำหรับผู้ดูแลระบบ</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ร้านเช่าเครื่อง (Broker)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --bg-primary: #0a0e17;
            --bg-card: rgba(17, 24, 39, 0.65);
            --bg-input: rgba(15, 23, 42, 0.6);
            --border-subtle: rgba(99, 102, 241, 0.15);
            --border-focus: rgba(129, 140, 248, 0.5);
            --accent-primary: <?= $config['theme_accent'] ?? '#6366f1' ?>;
            --accent-secondary: <?= $config['theme_accent'] ?? '#6366f1' ?>;
            --accent-gradient: linear-gradient(135deg, <?= $config['theme_accent'] ?? '#6366f1' ?>, #8b5cf6);
            --accent-glow: rgba(99, 102, 241, 0.35);
            --text-primary: #f8fafc;
            --text-secondary: #94a3b8;
            --radius-md: 12px;
            --radius-lg: 20px;
        }

        * { font-family: 'Inter', 'Noto Sans Thai', sans-serif; }
        
        body { 
            background: var(--bg-primary); 
            color: var(--text-primary); 
            min-height: 100vh;
            margin: 0; 
            overflow: hidden;
            position: relative;
        }
        
        .app-wrapper {
            min-height: 100vh;
            width: 100vw;
            position: relative;
            z-index: 10;
        }

        body::before, body::after {
            content: ''; position: absolute; border-radius: 50%; filter: blur(120px); opacity: 0.15; z-index: -1; animation: floatOrb 25s ease-in-out infinite alternate;
        }
        body::before { width: 50vw; height: 50vw; background: var(--accent-secondary); top: -20vh; left: -10vw; }
        body::after { width: 40vw; height: 40vw; background: #c084fc; bottom: -10vh; right: -10vw; animation-delay: -5s; }

        @keyframes floatOrb {
            0% { transform: translate(0, 0) scale(1); }
            50% { transform: translate(3vw, -5vh) scale(1.05); }
            100% { transform: translate(-2vw, 4vh) scale(0.95); }
        }

        .login-card { 
            background: var(--bg-card); 
            backdrop-filter: blur(20px) saturate(1.2); 
            border: 1px solid var(--border-subtle); 
            border-radius: var(--radius-lg); 
            padding: 2.5rem; 
            width: 90%; 
            max-width: 420px; 
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            box-shadow: 0 20px 60px rgba(0,0,0,0.5), inset 0 1px 0 rgba(255,255,255,0.05); 
            z-index: 20;
        }

        .brand-icon { 
            width: 70px; height: 70px;
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid var(--border-subtle);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 2.2rem; 
            color: var(--accent-primary); 
            margin: 0 auto 1.5rem auto; 
            box-shadow: 0 0 30px var(--accent-glow);
        }

        .title { 
            text-align: center; 
            font-weight: 800; 
            font-size: 1.6rem;
            margin-bottom: 2rem; 
            background: linear-gradient(135deg, #e0e7ff, #818cf8);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            color: transparent;
        }

        .form-control { 
            background: var(--bg-input) !important;
            background-color: var(--bg-input) !important;
            border: 1px solid var(--border-subtle); 
            color: var(--text-primary) !important; 
            padding: 0.8rem 1rem; 
            border-radius: var(--radius-md); 
            font-size: 0.95rem;
            transition: all 0.3s ease;
        }
        
        /* Fix Chrome autofill turning inputs white/yellow */
        .form-control:-webkit-autofill,
        .form-control:-webkit-autofill:hover, 
        .form-control:-webkit-autofill:focus, 
        .form-control:-webkit-autofill:active {
            -webkit-box-shadow: 0 0 0 30px rgba(15, 23, 42, 0.9) inset !important;
            -webkit-text-fill-color: var(--text-primary) !important;
            transition: background-color 5000s ease-in-out 0s;
        }
        
        .form-control:focus { 
            background: rgba(15, 23, 42, 0.8) !important; 
            color: var(--text-primary); 
            border-color: var(--border-focus); 
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.15); 
            outline: none;
        }
        
        .form-control::placeholder { color: var(--text-secondary); opacity: 0.7; }

        .btn-primary { 
            background: var(--accent-gradient); 
            border: none; 
            color: #fff; 
            font-weight: 600; 
            padding: 0.8rem; 
            border-radius: var(--radius-md); 
            font-size: 1rem; 
            letter-spacing: 0.5px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); 
            box-shadow: 0 4px 15px var(--accent-glow);
        }
        
        .btn-primary:hover { 
            transform: translateY(-2px); 
            box-shadow: 0 8px 25px var(--accent-glow); 
            color: #fff; 
        }

        .nav-tabs { 
            border-bottom: 1px solid var(--border-subtle); 
            margin-bottom: 1.8rem; 
        }
        
        .nav-tabs .nav-link { 
            color: var(--text-secondary); 
            border: none; 
            background: transparent !important;
            background-color: transparent !important;
            padding: 0.6rem 1.2rem; 
            font-weight: 600; 
            transition: color 0.3s;
        }
        
        .nav-tabs .nav-link.active { 
            color: var(--text-primary) !important; 
            border-bottom: 2px solid var(--accent-primary) !important; 
            border-color: transparent transparent var(--accent-primary) transparent !important;
            background: transparent !important;
            background-color: transparent !important;
        }
        
        .nav-tabs .nav-link:hover { 
            color: var(--text-primary); 
            border-color: transparent; 
        }
        
        .alert {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            border-radius: var(--radius-md);
            font-size: 0.9rem;
            padding: 0.8rem 1rem;
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border-color: rgba(34, 197, 94, 0.2);
            color: #86efac;
        }
    </style>
</head>
<body>

<div class="app-wrapper">
    <div class="login-card">
        <?php $loginLogo = $config['shop_logo'] ?? ''; ?>
        <?php if (!empty($loginLogo)): ?>
            <div class="brand-icon" style="background:transparent; border:none; box-shadow:none;">
                <img src="<?= htmlspecialchars($loginLogo) ?>" alt="Logo" style="width:60px; height:60px; border-radius:14px; object-fit:cover;" onerror="this.outerHTML='<i class=\'bi bi-rocket-takeoff-fill\'></i>';">
            </div>
        <?php else: ?>
            <div class="brand-icon"><i class="bi bi-rocket-takeoff-fill"></i></div>
        <?php endif; ?>
    <h3 class="title"><?= htmlspecialchars($config['shop_name'] ?? 'Premium Rental') ?></h3>
    <?php if (!empty($config['shop_description'])): ?>
        <p class="text-center mb-3" style="color: var(--text-secondary); font-size: 0.85rem; margin-top: -1rem;"><?= htmlspecialchars($config['shop_description']) ?></p>
    <?php endif; ?>
    
    <div id="alertMsg" class="alert d-none"></div>

    <ul class="nav nav-tabs justify-content-center" id="authTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane" type="button" role="tab">เข้าสู่ระบบ</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="register-tab" data-bs-toggle="tab" data-bs-target="#register-pane" type="button" role="tab">สมัครสมาชิก</button>
        </li>
    </ul>

    <div class="tab-content" id="authTabsContent">
        <!-- Login Form -->
        <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
            <form id="loginForm" onsubmit="handleAuth(event, 'login')">
                <div class="mb-3">
                    <input type="text" class="form-control" name="username" placeholder="Username" required>
                </div>
                <div class="mb-4">
                    <input type="password" class="form-control" name="password" placeholder="Password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ</button>
            </form>
        </div>

        <!-- Register Form -->
        <div class="tab-pane fade" id="register-pane" role="tabpanel">
            <form id="registerForm" onsubmit="handleAuth(event, 'register')">
                <div class="mb-3">
                    <input type="text" class="form-control" name="username" placeholder="Username (3-20 ตัวอักษร)" required minlength="3" maxlength="20">
                </div>
                <div class="mb-3">
                    <input type="password" class="form-control" name="password" placeholder="Password (อย่างน้อย 6 ตัวอักษร)" required minlength="6">
                </div>
                <div class="mb-4">
                    <input type="password" class="form-control" name="password_confirm" placeholder="ยืนยัน Password" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-person-plus-fill"></i> สมัครสมาชิก</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function handleAuth(e, action) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('button');
    const alertMsg = document.getElementById('alertMsg');
    const formData = new FormData(form);
    
    if (action === 'register' && formData.get('password') !== formData.get('password_confirm')) {
        alertMsg.className = 'alert alert-danger d-block';
        alertMsg.innerHTML = '<i class="bi bi-x-circle-fill"></i> รหัสผ่านไม่ตรงกัน';
        return;
    }

    formData.append('action', action);
    
    btn.disabled = true;
    btn.innerHTML = '<i class="spinner-border spinner-border-sm"></i> กำลังดำเนินการ...';
    
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            alertMsg.className = 'alert alert-success d-block';
            alertMsg.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + data.message;
            setTimeout(() => { window.location.href = 'dashboard.php'; }, 1000);
        } else {
            alertMsg.className = 'alert alert-danger d-block';
            alertMsg.innerHTML = '<i class="bi bi-x-circle-fill"></i> ' + (data.message || 'Error');
            btn.disabled = false;
            btn.innerHTML = action === 'login' ? '<i class="bi bi-box-arrow-in-right"></i> เข้าสู่ระบบ' : '<i class="bi bi-person-plus-fill"></i> สมัครสมาชิก';
        }
    } catch (err) {
        alertMsg.className = 'alert alert-danger d-block';
        alertMsg.innerHTML = '<i class="bi bi-x-circle-fill"></i> Connection Error';
        btn.disabled = false;
        btn.innerHTML = action === 'login' ? 'เข้าสู่ระบบ' : 'สมัครสมาชิก';
    }
}
</script>
</body>
</html>
