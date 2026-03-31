<?php
// broker/admin.php - Broker Control Panel
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/file_helper.php';
require_once __DIR__ . '/lib/main_api.php';

require_broker_admin();

$configFile = __DIR__ . '/data/config.json';
$config = load_json($configFile) ?: [];

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'logout') {
        session_destroy();
        header('Location: admin_login.php');
        exit;
    }

    // Reset All Settings
    if (isset($_POST['action']) && $_POST['action'] === 'reset_all') {
        $dataDir = __DIR__ . '/data';
        
        // Clear all config completely
        save_json($configFile, []);
        
        // Clear users
        $usersFile = $dataDir . '/users.json';
        if (file_exists($usersFile)) {
            save_json($usersFile, []);
        }
        
        // Clear history
        $historyFile = $dataDir . '/history.json';
        if (file_exists($historyFile)) {
            save_json($historyFile, []);
        }
        
        // Delete debug log
        $debugLog = $dataDir . '/api_debug.log';
        if (file_exists($debugLog)) {
            @unlink($debugLog);
        }
        
        // Delete backup files
        foreach (glob($dataDir . '/*.bak') as $bakFile) {
            @unlink($bakFile);
        }
        
        // Delete lock files
        foreach (glob($dataDir . '/*.lock') as $lockFile) {
            @unlink($lockFile);
        }
        
        // Destroy session and redirect to setup new admin
        session_destroy();
        header('Location: admin_login.php?reset=1');
        exit;
    }
    
    // Route form actions
    $formAction = $_POST['action'] ?? 'save_settings';

    if ($formAction === 'save_main_system') {
        $config['main_username'] = trim($_POST['main_username'] ?? '');
        if (!empty($_POST['main_password'])) {
            $config['main_password'] = $_POST['main_password'];
        }
        $config['main_shop_id'] = trim($_POST['main_shop_id'] ?? '');
        $config['main_api_key'] = trim($_POST['main_api_key'] ?? '');
        $config['main_system_url'] = trim($_POST['main_system_url'] ?? 'https://cusmo84.online/api/rental_bridge_api.php');
        unset($config['auth_token']);
    } else if ($formAction === 'save_settings') {
        $config['markup_hourly'] = floatval($_POST['markup_hourly'] ?? 0);
        $config['markup_daily'] = floatval($_POST['markup_daily'] ?? 0);
        $config['markup_monthly'] = floatval($_POST['markup_monthly'] ?? 0);

        $config['truemoney_min'] = floatval($_POST['truemoney_min'] ?? 10);
        $config['truemoney_fee'] = floatval($_POST['truemoney_fee'] ?? 0);
        $config['truemoney_phone'] = trim($_POST['truemoney_phone'] ?? '');

        // Shop Branding
        $config['shop_name'] = trim($_POST['shop_name'] ?? $config['shop_name'] ?? 'Premium Rental');
        $config['shop_description'] = trim($_POST['shop_description'] ?? $config['shop_description'] ?? '');

        // Logo Upload
        if (!empty($_FILES['shop_logo_file']['name']) && $_FILES['shop_logo_file']['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'image/svg+xml'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['shop_logo_file']['tmp_name']);
            finfo_close($finfo);
            if (in_array($mimeType, $allowedTypes)) {
                $ext = pathinfo($_FILES['shop_logo_file']['name'], PATHINFO_EXTENSION);
                $logoFileName = 'shop_logo_' . time() . '.' . $ext;
                $uploadDir = __DIR__ . '/data/uploads/';
                // Delete old logo if exists
                $oldLogo = $config['shop_logo'] ?? '';
                if (!empty($oldLogo) && file_exists(__DIR__ . '/' . $oldLogo)) {
                    @unlink(__DIR__ . '/' . $oldLogo);
                }
                if (move_uploaded_file($_FILES['shop_logo_file']['tmp_name'], $uploadDir . $logoFileName)) {
                    $config['shop_logo'] = 'data/uploads/' . $logoFileName;
                }
            }
        } elseif (isset($_POST['delete_logo']) && $_POST['delete_logo'] === '1') {
            $oldLogo = $config['shop_logo'] ?? '';
            if (!empty($oldLogo) && file_exists(__DIR__ . '/' . $oldLogo)) {
                @unlink(__DIR__ . '/' . $oldLogo);
            }
            $config['shop_logo'] = '';
        } else {
            // Preserve existing
            $config['shop_logo'] = $config['shop_logo'] ?? '';
        }

        // Theme
        $config['theme_accent'] = trim($_POST['theme_accent'] ?? $config['theme_accent'] ?? '#6366f1');

        // Announcement
        $config['announcement'] = trim($_POST['announcement'] ?? $config['announcement'] ?? '');
        $config['announcement_type'] = trim($_POST['announcement_type'] ?? $config['announcement_type'] ?? 'info');

        // Contact
        $config['contact_discord'] = trim($_POST['contact_discord'] ?? $config['contact_discord'] ?? '');
        $config['contact_line'] = trim($_POST['contact_line'] ?? $config['contact_line'] ?? '');
        $config['contact_facebook'] = trim($_POST['contact_facebook'] ?? $config['contact_facebook'] ?? '');

        // Operating Hours
        $config['operating_hours'] = trim($_POST['operating_hours'] ?? $config['operating_hours'] ?? '24 ชั่วโมง');
    }

    if (save_json($configFile, $config)) {
        if ($formAction === 'save_main_system') {
            $api = new MainSystemAPI();
            $sess = $api->checkSession();
            if (($sess['status'] ?? '') === 'success' && !empty($sess['logged_in'])) {
                $message = 'บันทึกและเชื่อมต่อกับเว็บหลักสำเร็จ! (พ้อยท์คงเหลือ: ' . $sess['points'] . ')';
                $messageType = 'success';
            } else {
                $message = 'บันทึกแล้ว แต่ไม่สามารถเชื่อมต่อเว็บหลักได้ — ตรวจสอบ Username / Password / Shop ID / API Key (' . ($sess['message'] ?? 'ไม่ทราบสาเหตุ') . ')';
                $messageType = 'warning';
            }
        } else {
            $message = 'บันทึกข้อมูลการตั้งค่าระบบเรียบร้อยแล้ว';
            $messageType = 'success';
        }
    } else {
        $message = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
        $messageType = 'error';
    }
}

// Load config again to ensure we have latest
$config = load_json($configFile) ?: [];

$api = new MainSystemAPI();
$sess = $api->checkSession();
$isConnected = (($sess['status'] ?? '') === 'success' && !empty($sess['logged_in']));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แผงควบคุมผู้ดูแลระบบ — Broker Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        /* ═══════════════════════════════════════════
           DESIGN SYSTEM — Premium Dark Theme
           ═══════════════════════════════════════════ */
        :root {
            --bg-primary: #0a0e17;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.7);
            --bg-card-hover: rgba(17, 24, 39, 0.9);
            --bg-input: rgba(15, 23, 42, 0.8);
            --border-subtle: rgba(99, 102, 241, 0.15);
            --border-glow: rgba(99, 102, 241, 0.4);
            --accent-primary: #818cf8;
            --accent-secondary: #6366f1;
            --accent-gradient: linear-gradient(135deg, #818cf8, #6366f1, #4f46e5);
            --accent-glow: rgba(99, 102, 241, 0.25);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --success: #34d399;
            --success-bg: rgba(52, 211, 153, 0.1);
            --warning: #fbbf24;
            --warning-bg: rgba(251, 191, 36, 0.1);
            --danger: #f87171;
            --danger-bg: rgba(248, 113, 113, 0.1);
            --danger-deep: #dc2626;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.3);
            --shadow-md: 0 4px 24px rgba(0,0,0,0.4);
            --shadow-lg: 0 8px 40px rgba(0,0,0,0.5);
            --shadow-glow: 0 0 30px var(--accent-glow);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', 'Noto Sans Thai', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Animated background orbs */
        body::before, body::after {
            content: '';
            position: fixed;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            z-index: -1;
            animation: floatOrb 20s ease-in-out infinite;
        }
        body::before {
            width: 600px; height: 600px;
            background: var(--accent-secondary);
            top: -200px; right: -100px;
        }
        body::after {
            width: 500px; height: 500px;
            background: #7c3aed;
            bottom: -150px; left: -100px;
            animation-delay: -10s;
        }

        @keyframes floatOrb {
            0%, 100% { transform: translate(0, 0) scale(1); }
            33% { transform: translate(40px, -30px) scale(1.05); }
            66% { transform: translate(-20px, 20px) scale(0.95); }
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(24px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes slideInLeft {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        @keyframes shimmer {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }

        @keyframes borderGlow {
            0%, 100% { border-color: rgba(248, 113, 113, 0.3); }
            50% { border-color: rgba(248, 113, 113, 0.7); }
        }

        /* ═══════════ NAVBAR ═══════════ */
        .top-nav {
            background: rgba(10, 14, 23, 0.85);
            backdrop-filter: blur(20px) saturate(1.5);
            -webkit-backdrop-filter: blur(20px) saturate(1.5);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.75rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
            animation: fadeInUp 0.5s ease-out;
        }

        .nav-brand {
            font-weight: 800;
            font-size: 1.15rem;
            background: var(--accent-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            text-decoration: none;
            letter-spacing: -0.3px;
        }

        .nav-btn {
            padding: 0.4rem 1rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .nav-btn-active {
            background: var(--accent-gradient);
            color: #fff;
            border: none;
            box-shadow: var(--shadow-glow);
        }

        .nav-btn-outline {
            background: transparent;
            color: var(--text-secondary);
            border: 1px solid var(--border-subtle);
        }
        .nav-btn-outline:hover {
            color: var(--accent-primary);
            border-color: var(--accent-primary);
            background: var(--accent-glow);
        }

        .nav-btn-danger {
            background: transparent;
            color: var(--danger);
            border: 1px solid rgba(248, 113, 113, 0.3);
        }
        .nav-btn-danger:hover {
            background: var(--danger-bg);
            border-color: var(--danger);
        }

        /* ═══════════ ALERT MESSAGES ═══════════ */
        .alert-custom {
            border-radius: var(--radius-md);
            border: 1px solid;
            backdrop-filter: blur(10px);
            padding: 1rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            animation: fadeInUp 0.5s ease-out;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .alert-custom .bi { font-size: 1.2rem; }
        .alert-custom .btn-close { filter: invert(1); opacity: 0.5; }
        .alert-custom .btn-close:hover { opacity: 1; }

        .alert-success-custom {
            background: var(--success-bg);
            border-color: rgba(52, 211, 153, 0.3);
            color: var(--success);
        }
        .alert-warning-custom {
            background: var(--warning-bg);
            border-color: rgba(251, 191, 36, 0.3);
            color: var(--warning);
        }
        .alert-error-custom {
            background: var(--danger-bg);
            border-color: rgba(248, 113, 113, 0.3);
            color: var(--danger);
        }

        /* ═══════════ CARDS ═══════════ */
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(16px) saturate(1.3);
            -webkit-backdrop-filter: blur(16px) saturate(1.3);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 1.25rem;
            transition: var(--transition);
            animation: fadeInUp 0.6s ease-out backwards;
        }
        .glass-card:nth-child(1) { animation-delay: 0.05s; }
        .glass-card:nth-child(2) { animation-delay: 0.15s; }
        .glass-card:nth-child(3) { animation-delay: 0.25s; }

        .glass-card:hover {
            border-color: var(--border-glow);
            box-shadow: var(--shadow-md), 0 0 20px var(--accent-glow);
            transform: translateY(-2px);
        }

        .card-head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-subtle);
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--accent-primary);
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(99, 102, 241, 0.04);
        }
        .card-head .bi {
            font-size: 1.1rem;
            opacity: 0.8;
        }

        .card-content {
            padding: 1.25rem;
        }

        /* ═══════════ STATUS INDICATOR ═══════════ */
        .status-dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
            animation: pulse 2s ease-in-out infinite;
        }
        .status-dot.online { background: var(--success); box-shadow: 0 0 8px var(--success); }
        .status-dot.offline { background: var(--danger); box-shadow: 0 0 8px var(--danger); }

        .status-connected {
            color: var(--success);
            font-weight: 700;
            font-size: 1.1rem;
        }
        .status-disconnected {
            color: var(--danger);
            font-weight: 700;
            font-size: 1.1rem;
        }

        .points-display {
            font-size: 1.5rem;
            font-weight: 800;
            background: linear-gradient(135deg, #818cf8, #a78bfa, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ═══════════ FORMS ═══════════ */
        .form-label {
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.82rem;
            margin-bottom: 0.4rem;
            letter-spacing: 0.2px;
        }

        .form-control {
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            border-radius: var(--radius-sm);
            padding: 0.6rem 0.9rem;
            font-size: 0.88rem;
            transition: var(--transition);
        }
        .form-control:focus {
            background: var(--bg-input);
            color: var(--text-primary);
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }
        .form-control::placeholder {
            color: var(--text-muted);
            font-weight: 400;
        }

        .input-group-text {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid var(--border-subtle);
            color: var(--accent-primary);
            font-weight: 600;
            font-size: 0.85rem;
        }

        .form-hint {
            color: var(--text-muted);
            font-size: 0.75rem;
            margin-top: 0.3rem;
        }

        /* ═══════════ BUTTONS ═══════════ */
        .btn-accent {
            background: var(--accent-gradient);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.88rem;
            padding: 0.65rem 1.5rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        .btn-accent::before {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.15), transparent);
            transition: left 0.5s;
        }
        .btn-accent:hover::before { left: 100%; }
        .btn-accent:hover {
            box-shadow: var(--shadow-glow);
            transform: translateY(-1px);
            color: #fff;
        }
        .btn-accent:active { transform: translateY(0); }

        .btn-save-fee {
            background: linear-gradient(135deg, #34d399, #10b981);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.85rem;
            padding: 0.6rem 1rem;
            transition: var(--transition);
        }
        .btn-save-fee:hover {
            box-shadow: 0 0 20px rgba(52, 211, 153, 0.3);
            transform: translateY(-1px);
            color: #fff;
        }

        /* ═══════════ DANGER ZONE ═══════════ */
        .danger-card {
            background: rgba(127, 29, 29, 0.15);
            backdrop-filter: blur(16px);
            border: 1px solid rgba(248, 113, 113, 0.25);
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 1.25rem;
            transition: var(--transition);
            animation: fadeInUp 0.7s ease-out backwards;
            animation-delay: 0.35s;
        }
        .danger-card:hover {
            border-color: rgba(248, 113, 113, 0.5);
            animation: borderGlow 2s ease-in-out infinite;
        }

        .danger-head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid rgba(248, 113, 113, 0.2);
            font-weight: 700;
            font-size: 0.9rem;
            color: var(--danger);
            display: flex;
            align-items: center;
            gap: 10px;
            background: rgba(220, 38, 38, 0.08);
        }

        .danger-list {
            list-style: none;
            padding: 0;
            margin: 0 0 1rem 0;
        }
        .danger-list li {
            padding: 0.35rem 0;
            padding-left: 1.5rem;
            color: var(--warning);
            font-size: 0.8rem;
            font-weight: 500;
            position: relative;
        }
        .danger-list li::before {
            content: '⚠';
            position: absolute;
            left: 0;
            font-size: 0.75rem;
        }

        .btn-reset {
            background: linear-gradient(135deg, #ef4444, #dc2626, #b91c1c);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.9rem;
            padding: 0.75rem 1.5rem;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .btn-reset::before {
            content: '';
            position: absolute;
            top: 0; left: -100%; width: 100%; height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.12), transparent);
            transition: left 0.5s;
        }
        .btn-reset:hover::before { left: 100%; }
        .btn-reset:hover {
            box-shadow: 0 0 30px rgba(239, 68, 68, 0.4), 0 0 60px rgba(239, 68, 68, 0.15);
            transform: scale(1.02);
            color: #fff;
        }

        /* ═══════════ MODAL ═══════════ */
        .modal-content {
            background: var(--bg-secondary);
            border: 1px solid rgba(248, 113, 113, 0.3);
            border-radius: var(--radius-xl);
            box-shadow: 0 20px 60px rgba(0,0,0,0.7), 0 0 40px rgba(248, 113, 113, 0.1);
        }
        .modal-header {
            border-bottom: 1px solid rgba(248, 113, 113, 0.15);
            padding: 1.25rem 1.5rem;
        }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            border-top: 1px solid rgba(248, 113, 113, 0.15);
            padding: 1rem 1.5rem;
        }
        .modal-backdrop.show { opacity: 0.7; }

        .modal .alert-danger {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: var(--radius-md);
            color: var(--danger);
        }

        /* ═══════════ INFO BADGE ═══════════ */
        .info-badge {
            background: rgba(99, 102, 241, 0.1);
            border: 1px solid rgba(99, 102, 241, 0.2);
            border-radius: var(--radius-sm);
            padding: 0.6rem 1rem;
            color: var(--accent-primary);
            font-size: 0.82rem;
            font-weight: 500;
        }

        /* ═══════════ HIGHLIGHT LABEL ═══════════ */
        .label-detail {
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 400;
        }
        .label-value {
            color: var(--text-primary);
            font-weight: 600;
        }

        /* ═══════════ COLOR PRESETS ═══════════ */
        .color-preset {
            width: 30px; height: 30px;
            border-radius: 8px;
            border: 2px solid rgba(255,255,255,0.1);
            cursor: pointer;
            transition: var(--transition);
            position: relative;
        }
        .color-preset:hover {
            transform: scale(1.2);
            border-color: rgba(255,255,255,0.5);
            box-shadow: 0 0 12px rgba(255,255,255,0.2);
        }
        .color-preset.active::after {
            content: '✓';
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 0.75rem;
            font-weight: 900;
            text-shadow: 0 1px 3px rgba(0,0,0,0.5);
        }

        /* ═══════════ SCROLLBAR ═══════════ */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: var(--border-subtle); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--accent-primary); }

        /* ═══════════ RESPONSIVE ═══════════ */
        @media (max-width: 768px) {
            .top-nav .container { flex-wrap: wrap; gap: 0.5rem; }
            .nav-links { display: flex; gap: 0.4rem; flex-wrap: wrap; }
            .points-display { font-size: 1.2rem; }
        }
    </style>
</head>
<body>

    <!-- ═══════════ NAVIGATION ═══════════ -->
    <nav class="top-nav">
        <div class="container d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <a class="nav-brand" href="admin.php">
                    <i class="bi bi-cpu"></i> แผงควบคุมผู้ดูแล
                </a>
                <div class="nav-links d-flex gap-2">
                    <a class="nav-btn nav-btn-active" href="admin.php">
                        <i class="bi bi-gear-fill"></i> ตั้งค่าระบบ
                    </a>
                    <a class="nav-btn nav-btn-outline" href="admin_users.php">
                        <i class="bi bi-people-fill"></i> จัดการผู้ใช้
                    </a>
                </div>
            </div>
            <a class="nav-btn nav-btn-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                <i class="bi bi-box-arrow-right"></i> ออกจากระบบ
            </a>
            <form id="logout-form" action="admin.php" method="POST" style="display: none;">
                <input type="hidden" name="action" value="logout">
            </form>
        </div>
    </nav>

    <!-- ═══════════ MAIN CONTENT ═══════════ -->
    <div class="container py-4 pb-5">

        <?php if ($message): ?>
            <div class="alert-custom alert-<?= $messageType ?>-custom mb-4 position-relative">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : ($messageType === 'warning' ? 'exclamation-triangle-fill' : 'x-circle-fill') ?>"></i>
                <span class="flex-grow-1"><?= htmlspecialchars($message) ?></span>
                <button type="button" class="btn-close position-absolute top-50 end-0 translate-middle-y me-3" onclick="this.parentElement.remove()"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- ═══════ LEFT COLUMN ═══════ -->
            <div class="col-lg-4">

                <!-- สถานะ API -->
                <div class="glass-card">
                    <div class="card-head">
                        <i class="bi bi-broadcast"></i> สถานะเชื่อมต่อ API
                    </div>
                    <div class="card-content">
                        <?php if ($isConnected): ?>
                            <div class="status-connected mb-2">
                                <span class="status-dot online"></span> เชื่อมต่อสำเร็จ
                            </div>
                            <div class="label-detail mb-1">
                                บัญชีเว็บหลัก: <span class="label-value"><?= htmlspecialchars($sess['username'] ?? '-') ?></span>
                            </div>
                            <div class="label-detail mb-3">พ้อยท์คงเหลือ</div>
                            <div class="points-display"><?= htmlspecialchars($sess['points'] ?? '0.00') ?> พ้อยท์</div>
                        <?php else: ?>
                            <div class="status-disconnected mb-2">
                                <span class="status-dot offline"></span> ยังไม่ได้เชื่อมต่อ
                            </div>
                            <div class="label-detail">กรุณาตั้งค่าข้อมูลเชื่อมต่อเว็บหลักด้านขวา แล้วกดบันทึก</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ค่าธรรมเนียม -->
                <div class="glass-card">
                    <div class="card-head">
                        <i class="bi bi-wallet2"></i> ค่าธรรมเนียมเติมเงิน
                    </div>
                    <div class="card-content">
                        <form method="POST" id="feeForm">
                            <input type="hidden" name="action" value="save_settings">
                            <input type="hidden" name="main_username" value="<?= htmlspecialchars($config['main_username'] ?? '') ?>">
                            <input type="hidden" name="main_shop_id" value="<?= htmlspecialchars($config['main_shop_id'] ?? '') ?>">
                            <input type="hidden" name="main_api_key" value="<?= htmlspecialchars($config['main_api_key'] ?? '') ?>">
                            <input type="hidden" name="main_system_url" value="<?= htmlspecialchars($config['main_system_url'] ?? 'https://cusmo84.online/api/rental_bridge_api.php') ?>">
                            <input type="hidden" name="markup_hourly" value="<?= floatval($config['markup_hourly'] ?? 0) ?>">
                            <input type="hidden" name="markup_daily" value="<?= floatval($config['markup_daily'] ?? 0) ?>">
                            <input type="hidden" name="markup_monthly" value="<?= floatval($config['markup_monthly'] ?? 0) ?>">
                            <input type="hidden" name="shop_name" value="<?= htmlspecialchars($config['shop_name'] ?? 'Premium Rental') ?>">
                            <input type="hidden" name="shop_description" value="<?= htmlspecialchars($config['shop_description'] ?? '') ?>">
                            <input type="hidden" name="theme_accent" value="<?= htmlspecialchars($config['theme_accent'] ?? '#6366f1') ?>">
                            <input type="hidden" name="announcement" value="<?= htmlspecialchars($config['announcement'] ?? '') ?>">
                            <input type="hidden" name="announcement_type" value="<?= htmlspecialchars($config['announcement_type'] ?? 'info') ?>">
                            <input type="hidden" name="contact_discord" value="<?= htmlspecialchars($config['contact_discord'] ?? '') ?>">
                            <input type="hidden" name="contact_line" value="<?= htmlspecialchars($config['contact_line'] ?? '') ?>">
                            <input type="hidden" name="contact_facebook" value="<?= htmlspecialchars($config['contact_facebook'] ?? '') ?>">
                            <input type="hidden" name="operating_hours" value="<?= htmlspecialchars($config['operating_hours'] ?? '24 ชั่วโมง') ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">เบอร์โทรศัพท์ TrueMoney</label>
                                <input type="text" class="form-control" name="truemoney_phone" value="<?= htmlspecialchars($config['truemoney_phone'] ?? '') ?>" placeholder="08xxxxxxxx" required>
                                <div class="form-hint">เบอร์รับเงินจากลูกค้า (ผูกกับ TrueMoney Wallet)</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ยอดเติมขั้นต่ำ (บาท)</label>
                                <input type="number" class="form-control" name="truemoney_min" value="<?= floatval($config['truemoney_min'] ?? 10) ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">หักค่าธรรมเนียม (%)</label>
                                <input type="number" class="form-control" name="truemoney_fee" value="<?= floatval($config['truemoney_fee'] ?? 0) ?>" step="0.1">
                                <div class="form-hint">ลูกค้าจะได้พ้อยท์ = ยอดเติม − ค่าธรรมเนียม</div>
                            </div>
                            <button type="submit" class="btn-save-fee w-100">
                                <i class="bi bi-save"></i> บันทึกค่าธรรมเนียม
                            </button>
                        </form>
                    </div>
                </div>

                <!-- โซนอันตราย -->
                <div class="danger-card">
                    <div class="danger-head">
                        <i class="bi bi-radioactive"></i> โซนอันตราย
                    </div>
                    <div class="card-content">
                        <p class="label-detail mb-2">รีเซ็ตการตั้งค่าทั้งหมดกลับสู่สถานะเริ่มต้น:</p>
                        <ul class="danger-list mb-3">
                            <li>ลบการเชื่อมต่อเว็บหลัก (Username, Password, Shop ID)</li>
                            <li>ลบ Markup ราคาทั้งหมด</li>
                            <li>ลบค่าธรรมเนียม TrueMoney</li>
                            <li>ลบข้อมูลผู้ใช้ทุกคน</li>
                            <li>ลบประวัติการทำรายการ</li>
                            <li>ลบ Log และไฟล์สำรอง</li>
                            <li>ลบบัญชี Admin (ต้องสร้างใหม่)</li>
                        </ul>
                        <p style="color: var(--danger); font-size: 0.78rem; font-weight: 600;" class="mb-3">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            หลังรีเซ็ต ระบบจะกลับไปหน้าสร้างบัญชีผู้ดูแลใหม่
                        </p>
                        <button type="button" class="btn-reset w-100" data-bs-toggle="modal" data-bs-target="#resetModal">
                            <i class="bi bi-arrow-counterclockwise"></i> รีเซ็ตทั้งหมด
                        </button>
                    </div>
                </div>
            </div>

            <!-- ═══════ RIGHT COLUMN ═══════ -->
            <div class="col-lg-8">
                <?php $isConnLocked = !empty($config['main_api_key']) || !empty($config['main_shop_id']); ?>
                <form method="POST">
                    <input type="hidden" name="action" value="save_main_system">
                    <div class="glass-card" style="<?= $isConnLocked ? 'border: 1px solid rgba(52, 211, 153, 0.4); box-shadow: 0 0 20px rgba(52, 211, 153, 0.1);' : 'border: 1px solid var(--accent-primary); box-shadow: 0 0 20px var(--accent-glow);' ?>">
                        <div class="card-head d-flex justify-content-between align-items-center">
                            <div><i class="bi bi-link-45deg"></i> ตั้งค่าเชื่อมต่อเว็บหลัก (Main System)</div>
                            <?php if($isConnLocked): ?>
                                <span class="badge" style="background: rgba(52, 211, 153, 0.15); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.4); font-size:0.75rem;"><i class="bi bi-lock-fill"></i> ล็อกการเชื่อมต่อแล้ว</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-content">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ชื่อผู้ใช้เว็บหลัก</label>
                                    <input type="text" class="form-control" name="main_username" value="<?= htmlspecialchars($config['main_username'] ?? '') ?>" required placeholder="เช่น user_broker1" <?= $isConnLocked ? 'readonly tabindex="-1" style="background: rgba(15,23,42,0.6); opacity:0.7; cursor:not-allowed;"' : '' ?>>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">รหัสผ่านเว็บหลัก</label>
                                    <input type="password" class="form-control" name="main_password" placeholder="<?= ($isConnLocked || !empty($config['main_password'])) ? '(ซ่อนรหัสผ่าน)' : 'กรอกรหัสผ่าน' ?>" <?= ($isConnLocked) ? 'readonly tabindex="-1" style="background: rgba(15,23,42,0.6); opacity:0.7; cursor:not-allowed;"' : 'required' ?>>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">รหัสร้านค้า (Shop ID)</label>
                                <input type="text" class="form-control" name="main_shop_id" value="<?= htmlspecialchars($config['main_shop_id'] ?? '') ?>" required placeholder="เช่น admin หรือรหัสร้านของคุณ" <?= $isConnLocked ? 'readonly tabindex="-1" style="background: rgba(15,23,42,0.6); opacity:0.7; cursor:not-allowed;"' : '' ?>>
                            </div>
                            <div class="mb-3">
                                <label class="form-label text-warning"><i class="bi bi-key-fill"></i> Bridge API Key</label>
                                <input type="text" class="form-control border-warning" name="main_api_key" value="<?= htmlspecialchars($config['main_api_key'] ?? '') ?>" required placeholder="sk_... (ได้รับจากเว็บหลัก)" <?= $isConnLocked ? 'readonly tabindex="-1" style="background: rgba(15,23,42,0.6); opacity:0.7; cursor:not-allowed;"' : '' ?>>
                                <div class="form-hint text-warning opacity-75">คีย์สำหรับยืนยันตัวตนกับเว็บหลัก (ผู้ให้บริการ)</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">URL เว็บหลัก (API Endpoint)</label>
                                <input type="text" class="form-control" name="main_system_url" value="<?= htmlspecialchars($config['main_system_url'] ?? 'https://cusmo84.online/api/rental_bridge_api.php') ?>" required placeholder="https://cusmo84.online/api/rental_bridge_api.php" <?= $isConnLocked ? 'readonly tabindex="-1" style="background: rgba(15,23,42,0.6); opacity:0.7; cursor:not-allowed;"' : '' ?>>
                                <div class="form-hint">URL ที่ชี้ไปยังไฟล์ rental_bridge_api.php ของเว็บหลัก</div>
                            </div>
                            
                            <?php if(!$isConnLocked): ?>
                                <hr style="border-color: rgba(255,255,255,0.05); margin: 1.25rem 0;">
                                <div class="text-end mt-2">
                                    <button type="submit" class="btn-accent px-4" style="background: var(--accent-gradient);">
                                        <i class="bi bi-link"></i> บันทึกและเชื่อมต่อ
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="text-center mt-3 d-flex align-items-center justify-content-center gap-2 p-2 rounded" style="background: rgba(15,23,42,0.5); border: 1px dashed rgba(255,255,255,0.1);">
                                    <i class="bi bi-shield-lock-fill text-success"></i>
                                    <span class="text-muted small">ระบบพร้อมใช้งานแล้ว หากต้องการแก้ไขข้อมูลการเชื่อมต่อต้องกดปุ่ม <b class="text-danger">รีเซ็ตทั้งหมด</b> (ด้านซ้ายมือ)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </form>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="save_settings">
                    <!-- ตั้งค่าร้าน & ธีม -->
                    <div class="glass-card">
                        <div class="card-head">
                            <i class="bi bi-shop"></i> ตั้งค่าร้านค้า & ธีม
                        </div>
                        <div class="card-content">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ชื่อร้าน</label>
                                    <input type="text" class="form-control" name="shop_name" value="<?= htmlspecialchars($config['shop_name'] ?? 'Premium Rental') ?>" placeholder="ชื่อร้านของคุณ">
                                    <div class="form-hint">แสดงที่ Navbar ของหน้าลูกค้า</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">โลโก้ร้าน</label>
                                    <?php $currentLogo = $config['shop_logo'] ?? ''; ?>
                                    <?php if (!empty($currentLogo)): ?>
                                        <div class="mb-2 d-flex align-items-center gap-2 p-2 rounded" style="background:rgba(15,23,42,0.5); border:1px solid var(--border-subtle); border-radius:8px !important;">
                                            <img src="<?= htmlspecialchars($currentLogo) ?>" alt="Logo" style="width:36px; height:36px; border-radius:8px; object-fit:cover;">
                                            <span class="text-secondary small flex-grow-1" style="word-break:break-all;"><?= basename($currentLogo) ?></span>
                                            <label class="d-flex align-items-center gap-1" style="cursor:pointer; color:var(--danger); font-size:0.78rem; font-weight:600; white-space:nowrap;">
                                                <input type="checkbox" name="delete_logo" value="1" style="accent-color:var(--danger);">
                                                <i class="bi bi-trash3"></i> ลบ
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" name="shop_logo_file" accept="image/*" style="font-size:0.85rem;">
                                    <div class="form-hint">รองรับ PNG, JPG, GIF, WEBP (ขนาดแนะนำ 200x200 px)</div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">คำอธิบายร้าน (แสดงหน้า Login)</label>
                                <input type="text" class="form-control" name="shop_description" value="<?= htmlspecialchars($config['shop_description'] ?? '') ?>" placeholder="บริการเช่าคอมพิวเตอร์ราคาถูก คุณภาพดี">
                            </div>

                            <?php
                            $logoUrl = $config['shop_logo'] ?? '';
                            $shopName = $config['shop_name'] ?? 'Premium Rental';
                            ?>
                            <div class="mb-3 p-3 rounded" style="background: rgba(15, 23, 42, 0.5); border: 1px dashed var(--border-subtle); border-radius: var(--radius-md) !important;">
                                <div class="form-label mb-2" style="font-size:0.75rem;">ตัวอย่าง Navbar</div>
                                <div class="d-flex align-items-center gap-2" style="background: rgba(10, 14, 23, 0.8); padding: 10px 16px; border-radius: 10px; border: 1px solid var(--border-subtle);">
                                    <?php if (!empty($logoUrl)): ?>
                                        <img src="<?= htmlspecialchars($logoUrl) ?>" alt="Logo" style="width:28px; height:28px; border-radius:6px; object-fit:cover;" onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <i class="bi bi-rocket-takeoff-fill" style="color: var(--accent-primary); font-size: 1.1rem;"></i>
                                    <?php endif; ?>
                                    <span style="font-weight:800; font-size:1rem; background: var(--accent-gradient); -webkit-background-clip:text; -webkit-text-fill-color:transparent;"><?= htmlspecialchars($shopName) ?></span>
                                </div>
                            </div>

                            <hr style="border-color: var(--border-subtle); margin: 1.25rem 0;">

                            <!-- Theme Color -->
                            <label class="form-label">สีธีมหลัก (Accent Color)</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <input type="color" name="theme_accent" id="themeAccentPicker" value="<?= htmlspecialchars($config['theme_accent'] ?? '#6366f1') ?>" style="width:44px; height:38px; border:2px solid var(--border-subtle); border-radius:8px; cursor:pointer; background:transparent; padding:2px;">
                                <span id="themeAccentHex" style="color:var(--text-secondary); font-family:monospace; font-size:0.85rem;"><?= htmlspecialchars($config['theme_accent'] ?? '#6366f1') ?></span>
                            </div>
                            <div class="d-flex gap-2 flex-wrap mb-1">
                                <button type="button" class="color-preset" style="background:#6366f1;" onclick="setThemeColor('#6366f1')" title="Indigo (Default)"></button>
                                <button type="button" class="color-preset" style="background:#8b5cf6;" onclick="setThemeColor('#8b5cf6')" title="Violet"></button>
                                <button type="button" class="color-preset" style="background:#ec4899;" onclick="setThemeColor('#ec4899')" title="Pink"></button>
                                <button type="button" class="color-preset" style="background:#ef4444;" onclick="setThemeColor('#ef4444')" title="Red"></button>
                                <button type="button" class="color-preset" style="background:#f97316;" onclick="setThemeColor('#f97316')" title="Orange"></button>
                                <button type="button" class="color-preset" style="background:#eab308;" onclick="setThemeColor('#eab308')" title="Yellow"></button>
                                <button type="button" class="color-preset" style="background:#22c55e;" onclick="setThemeColor('#22c55e')" title="Green"></button>
                                <button type="button" class="color-preset" style="background:#06b6d4;" onclick="setThemeColor('#06b6d4')" title="Cyan"></button>
                                <button type="button" class="color-preset" style="background:#3b82f6;" onclick="setThemeColor('#3b82f6')" title="Blue"></button>
                                <button type="button" class="color-preset" style="background:#64748b;" onclick="setThemeColor('#64748b')" title="Slate"></button>
                            </div>
                            <div class="form-hint">สีจะมีผลกับปุ่ม, ขอบ, และ accents ต่างๆ บนหน้าลูกค้า</div>
                        </div>
                    </div>

                    <!-- ประกาศ & ข้อมูลติดต่อ -->
                    <div class="glass-card">
                        <div class="card-head">
                            <i class="bi bi-megaphone-fill"></i> ประกาศ & ข้อมูลติดต่อ
                        </div>
                        <div class="card-content">
                            <div class="mb-3">
                                <label class="form-label">ข้อความประกาศ (แสดงบนหน้าลูกค้า)</label>
                                <input type="text" class="form-control" name="announcement" value="<?= htmlspecialchars($config['announcement'] ?? '') ?>" placeholder="เช่น ยินดีต้อนรับ! สมัครวันนี้รับฟรี 10 พ้อยท์">
                                <div class="form-hint">เว้นว่างไว้ถ้าไม่ต้องการแสดงประกาศ</div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ประเภทประกาศ</label>
                                <select class="form-control" name="announcement_type" style="background:var(--bg-input); color:var(--text-primary);">
                                    <option value="info" <?= ($config['announcement_type'] ?? 'info') === 'info' ? 'selected' : '' ?>>ℹ️ แจ้งข่าว (สีฟ้า)</option>
                                    <option value="success" <?= ($config['announcement_type'] ?? '') === 'success' ? 'selected' : '' ?>>✅ โปรโมชั่น (สีเขียว)</option>
                                    <option value="warning" <?= ($config['announcement_type'] ?? '') === 'warning' ? 'selected' : '' ?>>⚠️ เตือน (สีเหลือง)</option>
                                    <option value="danger" <?= ($config['announcement_type'] ?? '') === 'danger' ? 'selected' : '' ?>>🔴 สำคัญ (สีแดง)</option>
                                </select>
                            </div>
                            <hr style="border-color: var(--border-subtle); margin: 1.25rem 0;">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-discord text-info"></i> Discord</label>
                                    <input type="text" class="form-control" name="contact_discord" value="<?= htmlspecialchars($config['contact_discord'] ?? '') ?>" placeholder="https://discord.gg/...">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-line" style="color:#06C755;"></i> Line</label>
                                    <input type="text" class="form-control" name="contact_line" value="<?= htmlspecialchars($config['contact_line'] ?? '') ?>" placeholder="@line_id">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label"><i class="bi bi-facebook text-primary"></i> Facebook</label>
                                    <input type="text" class="form-control" name="contact_facebook" value="<?= htmlspecialchars($config['contact_facebook'] ?? '') ?>" placeholder="https://facebook.com/...">
                                </div>
                            </div>
                            <div class="mb-0">
                                <label class="form-label"><i class="bi bi-clock-fill"></i> เวลาทำการ</label>
                                <input type="text" class="form-control" name="operating_hours" value="<?= htmlspecialchars($config['operating_hours'] ?? '24 ชั่วโมง') ?>" placeholder="เช่น 24 ชั่วโมง หรือ 09:00 - 22:00">
                            </div>
                        </div>
                    </div>
                    <!-- ตั้งค่า Markup -->
                    <div class="glass-card">
                        <div class="card-head">
                            <i class="bi bi-tags-fill"></i> ตั้งค่าบวกราคาเพิ่ม (Markup)
                        </div>
                        <div class="card-content">
                            <div class="info-badge mb-3">
                                <i class="bi bi-info-circle"></i>
                                ราคาแสดงบนเว็บนี้ = ราคาเว็บหลัก + ราคาบวกเพิ่ม
                            </div>
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">บวกเพิ่มรายชั่วโมง</label>
                                    <div class="input-group">
                                        <span class="input-group-text">+</span>
                                        <input type="number" class="form-control" name="markup_hourly" value="<?= floatval($config['markup_hourly'] ?? 0) ?>" step="0.5">
                                        <span class="input-group-text">฿</span>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">บวกเพิ่มรายวัน</label>
                                    <div class="input-group">
                                        <span class="input-group-text">+</span>
                                        <input type="number" class="form-control" name="markup_daily" value="<?= floatval($config['markup_daily'] ?? 0) ?>" step="1">
                                        <span class="input-group-text">฿</span>
                                    </div>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label">บวกเพิ่มรายเดือน</label>
                                    <div class="input-group">
                                        <span class="input-group-text">+</span>
                                        <input type="number" class="form-control" name="markup_monthly" value="<?= floatval($config['markup_monthly'] ?? 0) ?>" step="10">
                                        <span class="input-group-text">฿</span>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Preserve Truemoney -->
                            <input type="hidden" name="truemoney_phone" value="<?= htmlspecialchars($config['truemoney_phone'] ?? '') ?>">
                            <input type="hidden" name="truemoney_min" value="<?= floatval($config['truemoney_min'] ?? 10) ?>">
                            <input type="hidden" name="truemoney_fee" value="<?= floatval($config['truemoney_fee'] ?? 0) ?>">
                            <!-- Branding/Theme/Contact fields are already in the form above, no hidden inputs needed -->

                            <div class="text-end mt-2">
                                <button type="submit" class="btn-accent px-4">
                                    <i class="bi bi-check2-circle"></i> บันทึกการตั้งค่าทั้งหมด
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ═══════════ RESET MODAL ═══════════ -->
    <div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" style="color: var(--danger); font-weight: 700;" id="resetModalLabel">
                        <i class="bi bi-exclamation-triangle-fill"></i> ยืนยันรีเซ็ตระบบทั้งหมด
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="ปิด"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <strong><i class="bi bi-exclamation-octagon"></i> คำเตือน!</strong><br>
                        การดำเนินการนี้จะลบข้อมูลทั้งหมดอย่างถาวร<br>
                        รวมถึง<strong>บัญชีผู้ดูแลระบบ</strong> — ไม่สามารถกู้คืนได้!
                    </div>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">
                        พิมพ์ <code style="color: var(--danger); font-weight: 700; font-size: 1rem;">RESET</code> เพื่อยืนยันการรีเซ็ต:
                    </p>
                    <input type="text" class="form-control" id="resetConfirmInput" placeholder="พิมพ์ RESET ที่นี่" autocomplete="off" spellcheck="false">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="border-radius: var(--radius-sm);">
                        <i class="bi bi-x-lg"></i> ยกเลิก
                    </button>
                    <form method="POST" id="resetForm" style="display:inline;">
                        <input type="hidden" name="action" value="reset_all">
                        <button type="submit" class="btn btn-danger" id="resetSubmitBtn" disabled style="border-radius: var(--radius-sm); font-weight: 700;">
                            <i class="bi bi-arrow-counterclockwise"></i> ยืนยันรีเซ็ตทั้งหมด
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // ═══════ Reset Confirmation ═══════
        const resetInput = document.getElementById('resetConfirmInput');
        const resetBtn = document.getElementById('resetSubmitBtn');
        
        resetInput.addEventListener('input', function() {
            const match = this.value.trim() === 'RESET';
            resetBtn.disabled = !match;
            if (match) {
                resetBtn.classList.add('animate__pulse');
            }
        });
        
        document.getElementById('resetModal').addEventListener('hidden.bs.modal', function() {
            resetInput.value = '';
            resetBtn.disabled = true;
        });

        // ═══════ Auto-dismiss alert after 8s ═══════
        const alertEl = document.querySelector('.alert-custom');
        if (alertEl) {
            setTimeout(() => {
                alertEl.style.transition = 'opacity 0.5s, transform 0.5s';
                alertEl.style.opacity = '0';
                alertEl.style.transform = 'translateY(-10px)';
                setTimeout(() => alertEl.remove(), 500);
            }, 8000);
        }

        // ═══════ Theme Color Picker ═══════
        const themeAccentPicker = document.getElementById('themeAccentPicker');
        const themeAccentHex = document.getElementById('themeAccentHex');
        
        if (themeAccentPicker) {
            themeAccentPicker.addEventListener('input', function() {
                themeAccentHex.textContent = this.value;
                highlightPreset(this.value);
            });
        }

        function setThemeColor(color) {
            themeAccentPicker.value = color;
            themeAccentHex.textContent = color;
            highlightPreset(color);
        }

        function highlightPreset(color) {
            document.querySelectorAll('.color-preset').forEach(btn => {
                const btnColor = btn.style.background || btn.style.backgroundColor;
                btn.classList.toggle('active', btn.getAttribute('onclick')?.includes(color));
            });
        }
        // Run on load
        highlightPreset(themeAccentPicker?.value || '#6366f1');
    </script>
</body>
</html>
