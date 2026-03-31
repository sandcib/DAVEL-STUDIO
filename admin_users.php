<?php
// broker/admin_users.php - Manage Local Broker Users
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/file_helper.php';

require_broker_admin();

$usersFile = __DIR__ . '/data/users.json';
$users = load_json($usersFile) ?: [];

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $username = trim($_POST['username'] ?? '');

    if ($action === 'delete') {
        if (isset($users[$username])) {
            unset($users[$username]);
            if (save_json($usersFile, $users)) {
                $message = "ลบผู้ใช้ $username สำเร็จ";
            } else {
                $message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit_points') {
        $points = floatval($_POST['points'] ?? 0);
        if (isset($users[$username])) {
            $users[$username]['points'] = $points;
            if (save_json($usersFile, $users)) {
                $message = "อัปเดตพ้อยท์ให้ $username สำเร็จ (เป็น $points)";
            } else {
                $message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'edit_password') {
        $new_password = $_POST['new_password'] ?? '';
        if (isset($users[$username]) && !empty($new_password)) {
            $users[$username]['password_hash'] = password_hash($new_password, PASSWORD_BCRYPT);
            if (save_json($usersFile, $users)) {
                $message = "เปลี่ยนรหัสผ่านให้ $username สำเร็จ";
            } else {
                $message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
                $messageType = 'danger';
            }
        }
    } elseif ($action === 'sync_rentals') {
        require_once __DIR__ . '/lib/main_api.php';
        $api = new MainSystemAPI();
        $res = $api->getMyRentals();
        if (($res['status'] ?? '') === 'success') {
            $mainRentals = $res['rentals'] ?? [];
            $mainDeviceIds = [];
            $mainEndTimes = [];
            foreach ($mainRentals as $r) {
                $mainDeviceIds[] = $r['device_id'];
                $mainEndTimes[$r['device_id']] = $r['end_time'];
            }
            
            $seenDevices = [];
            $fixedCount = 0;
            
            foreach ($users as $uname => &$u) {
                if (!isset($u['rentals']) || !is_array($u['rentals'])) continue;
                $validRentals = [];
                foreach ($u['rentals'] as $lr) {
                    $did = $lr['device_id'];
                    if (in_array($did, $mainDeviceIds) && !in_array($did, $seenDevices)) {
                        $seenDevices[] = $did;
                        $lr['end_time'] = $mainEndTimes[$did];
                        $validRentals[] = $lr;
                    } else {
                        $fixedCount++;
                    }
                }
                $u['rentals'] = $validRentals;
            }
            
            if (save_json($usersFile, $users)) {
                $message = "ซิงค์ข้อมูลสำเร็จ! อัปเดตเวลาและลบรายการที่ซ้ำซ้อนหรือหมดอายุไปแล้ว $fixedCount รายการ";
            } else {
                $message = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
                $messageType = 'danger';
            }
        } else {
            $message = "ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์หลักเพื่อดึงข้อมูลได้";
            $messageType = 'danger';
        }
    }
    
    // Reload users after modification
    $users = load_json($usersFile) ?: [];
}

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้งาน — Broker Users</title>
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
            --info: #38bdf8;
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
            top: -200px; left: -100px;
        }
        body::after {
            width: 500px; height: 500px;
            background: #7c3aed;
            bottom: -150px; right: -100px;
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

        /* ═══════════ NAVBAR ═══════════ */
        .top-nav {
            background: rgba(10, 14, 23, 0.85);
            backdrop-filter: blur(20px) saturate(1.5);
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

        /* ═══════════ CARDS ═══════════ */
        .glass-card {
            background: var(--bg-card);
            backdrop-filter: blur(16px) saturate(1.3);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 1.5rem;
            transition: var(--transition);
            animation: fadeInUp 0.6s ease-out backwards;
        }
        .glass-card:nth-child(1) { animation-delay: 0.1s; }
        .glass-card:nth-child(2) { animation-delay: 0.2s; }

        .glass-card:hover {
            border-color: var(--border-glow);
            box-shadow: var(--shadow-md), 0 0 20px var(--accent-glow);
            transform: translateY(-2px);
        }

        .card-head {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid var(--border-subtle);
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(99, 102, 241, 0.04);
        }
        
        .card-head-title {
            color: var(--accent-primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ═══════════ TABLES ═══════════ */
        .table-custom {
            width: 100%;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table-custom th {
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: rgba(15, 23, 42, 0.4);
            border-bottom: 1px solid var(--border-subtle);
            white-space: nowrap;
        }
        
        .table-custom td {
            padding: 1rem 1.25rem;
            font-size: 0.9rem;
            color: var(--text-primary);
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            vertical-align: middle;
            transition: var(--transition);
        }
        
        .table-custom tr:last-child td {
            border-bottom: none;
        }

        .table-custom tbody tr:hover td {
            background: rgba(99, 102, 241, 0.05);
        }

        .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--accent-gradient);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.9rem;
            margin-right: 12px;
            box-shadow: 0 4px 10px var(--accent-glow);
        }

        .points-badge {
            background: var(--success-bg);
            color: var(--success);
            border: 1px solid rgba(52, 211, 153, 0.3);
            padding: 0.3rem 0.6rem;
            border-radius: var(--radius-sm);
            font-weight: 700;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* ═══════════ BUTTONS ═══════════ */
        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-sm);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--border-subtle);
            background: rgba(15, 23, 42, 0.5);
            color: var(--text-secondary);
            transition: var(--transition);
            cursor: pointer;
            padding: 0;
            margin-left: 4px;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
        }
        
        .btn-action.edit { color: var(--success); border-color: rgba(52, 211, 153, 0.3); }
        .btn-action.edit:hover { background: var(--success); color: #fff; box-shadow: 0 4px 12px rgba(52, 211, 153, 0.3); }
        
        .btn-action.pass { color: var(--warning); border-color: rgba(251, 191, 36, 0.3); }
        .btn-action.pass:hover { background: var(--warning); color: #000; box-shadow: 0 4px 12px rgba(251, 191, 36, 0.3); }
        
        .btn-action.delete { color: var(--danger); border-color: rgba(248, 113, 113, 0.3); }
        .btn-action.delete:hover { background: var(--danger); color: #fff; box-shadow: 0 4px 12px rgba(248, 113, 113, 0.3); }

        .btn-sync {
            background: rgba(56, 189, 248, 0.1);
            color: var(--info);
            border: 1px solid rgba(56, 189, 248, 0.3);
            padding: 0.4rem 0.8rem;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            font-weight: 600;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
        }
        .btn-sync:hover {
            background: var(--info);
            color: #000;
            box-shadow: 0 4px 15px rgba(56, 189, 248, 0.4);
            transform: translateY(-1px);
        }

        /* ═══════════ MODALS ═══════════ */
        .modal-content {
            background: var(--bg-secondary);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-xl);
            box-shadow: 0 20px 60px rgba(0,0,0,0.7), 0 0 40px var(--accent-glow);
        }
        .modal-header {
            border-bottom: 1px solid rgba(255,255,255,0.05);
            padding: 1.25rem 1.5rem;
        }
        .modal-body { padding: 1.5rem; }
        .modal-footer {
            border-top: 1px solid rgba(255,255,255,0.05);
            padding: 1rem 1.5rem;
        }
        
        .modal-title { font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 8px; }
        
        .modal-content.border-danger { border-color: rgba(248, 113, 113, 0.5); box-shadow: 0 20px 60px rgba(0,0,0,0.7), 0 0 40px rgba(248, 113, 113, 0.15); }
        .modal-header.bg-danger { background: rgba(239, 68, 68, 0.1) !important; border-bottom: 1px solid rgba(239, 68, 68, 0.2); }
        .modal-header.bg-danger .modal-title { color: var(--danger); }

        .form-label {
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.85rem;
            margin-bottom: 0.4rem;
        }

        .form-control {
            background: var(--bg-input);
            border: 1px solid var(--border-subtle);
            color: var(--text-primary);
            border-radius: var(--radius-sm);
            padding: 0.6rem 0.9rem;
            transition: var(--transition);
        }
        .form-control:focus {
            background: var(--bg-input);
            color: var(--text-primary);
            border-color: var(--accent-primary);
            box-shadow: 0 0 0 3px var(--accent-glow);
        }
        .form-control:disabled {
            background: rgba(15, 23, 42, 0.4);
            color: var(--text-muted);
            border-color: rgba(255,255,255,0.05);
        }

        .btn-modal-action {
            padding: 0.6rem 1.5rem;
            border-radius: var(--radius-sm);
            font-weight: 600;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-modal-cancel {
            background: transparent;
            color: var(--text-secondary);
            border: 1px solid rgba(255,255,255,0.1);
        }
        .btn-modal-cancel:hover { background: rgba(255,255,255,0.05); color: var(--text-primary); }
        
        .btn-modal-success { background: linear-gradient(135deg, #34d399, #10b981); color: #fff; }
        .btn-modal-success:hover { box-shadow: 0 0 20px rgba(52, 211, 153, 0.3); transform: translateY(-1px); }
        
        .btn-modal-warning { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #000; }
        .btn-modal-warning:hover { box-shadow: 0 0 20px rgba(251, 191, 36, 0.3); transform: translateY(-1px); }
        
        .btn-modal-danger { background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; }
        .btn-modal-danger:hover { box-shadow: 0 0 20px rgba(239, 68, 68, 0.4); transform: translateY(-1px); }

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
            margin-bottom: 1.5rem;
        }
        .alert-success-custom { background: var(--success-bg); border-color: rgba(52, 211, 153, 0.3); color: var(--success); }
        .alert-danger-custom { background: var(--danger-bg); border-color: rgba(248, 113, 113, 0.3); color: var(--danger); }

        /* ═══════════ BADGES ═══════════ */
        .count-badge {
            background: rgba(99, 102, 241, 0.15);
            color: var(--accent-primary);
            border: 1px solid rgba(99, 102, 241, 0.3);
            padding: 0.2rem 0.6rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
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
                    <a class="nav-btn nav-btn-outline" href="admin.php">
                        <i class="bi bi-gear-fill"></i> ตั้งค่าระบบ
                    </a>
                    <a class="nav-btn nav-btn-active" href="admin_users.php">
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
            <div class="alert-custom alert-<?= $messageType === 'success' ? 'success' : 'danger' ?>-custom position-relative">
                <i class="bi bi-<?= $messageType === 'success' ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                <span class="flex-grow-1"><?= htmlspecialchars($message) ?></span>
                <button type="button" class="btn-close btn-close-white position-absolute top-50 end-0 translate-middle-y me-3" style="opacity:0.5;" onclick="this.parentElement.remove()"></button>
            </div>
        <?php endif; ?>

        <!-- LOCAL USERS TABLE -->
        <div class="glass-card">
            <div class="card-head">
                <div class="card-head-title">
                    <i class="bi bi-people-fill"></i> 
                    รายชื่อผู้ใช้งานในร้าน (Local Users)
                </div>
                <span class="count-badge">ทั้งหมด <?= count($users) ?> บัญชี</span>
            </div>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead>
                        <tr>
                            <th>ผู้ใช้งาน</th>
                            <th>พ้อยท์ (Local)</th>
                            <th>เวลาคงเหลือ/เก็บสะสม</th>
                            <th>วันที่สมัคร</th>
                            <th class="text-end">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-inbox fs-3 d-block mb-2"></i>ยังไม่มีผู้ใช้งาน</td></tr>
                        <?php else: ?>
                            <?php 
                            uasort($users, function($a, $b) {
                                return strtotime($b['created_at'] ?? '0') <=> strtotime($a['created_at'] ?? '0');
                            });
                            foreach ($users as $username => $user): 
                                $initial = strtoupper(mb_substr($username, 0, 1));
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="user-avatar"><?= $initial ?></div>
                                            <span class="fw-bold" style="color: var(--text-primary);"><?= htmlspecialchars($username) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="points-badge">
                                           <!--  <i class="bi bi-coin"></i> -->
                                            <?= number_format($user['points'] ?? 0, 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-clock-history text-secondary"></i>
                                            <span style="color: var(--text-primary); font-weight: 500;"><?= intval($user['stored_time'] ?? 0) ?> นาที</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span style="color: var(--text-muted); font-size: 0.85rem;">
                                            <i class="bi bi-calendar3 me-1"></i>
                                            <?= date('d/m/Y H:i', strtotime($user['created_at'] ?? 'now')) ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn-action edit" onclick="openPointsModal('<?= htmlspecialchars($username) ?>', <?= floatval($user['points'] ?? 0) ?>)" title="แก้ไขพ้อยท์">
                                            <i class="bi bi-wallet2"></i>
                                        </button>
                                        <button class="btn-action pass" onclick="openPasswordModal('<?= htmlspecialchars($username) ?>')" title="เปลี่ยนรหัสผ่าน">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <button class="btn-action delete" onclick="confirmDelete('<?= htmlspecialchars($username) ?>')" title="ลบผู้ใช้">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php
        $allRentals = [];
        foreach ($users as $uname => $u) {
            if (!empty($u['rentals'])) {
                foreach ($u['rentals'] as $r) {
                    $r['tenant_username'] = $uname;
                    $allRentals[] = $r;
                }
            }
        }
        usort($allRentals, function($a, $b) {
            return strtotime($b['start_time'] ?? '0') <=> strtotime($a['start_time'] ?? '0');
        });
        ?>

        <!-- ACTIVE RENTALS TABLE -->
        <div class="glass-card">
            <div class="card-head">
                <div class="card-head-title" style="color: var(--info);">
                    <i class="bi bi-pc-display-horizontal"></i> 
                    ผู้เช่าในร้านปัจจุบัน (Active Rentals)
                </div>
                <form method="POST" class="d-inline" onsubmit="return confirm('ยืนยันการทำ Sync ข้อมูลการเช่าให้ตรงกับเซิร์ฟเวอร์หลัก?\n(จะลบเครื่องที่หมดเวลาแล้ว และเครื่องที่เกิดการซ้ำซ้อนออก)')">
                    <input type="hidden" name="action" value="sync_rentals">
                    <button type="submit" class="btn-sync">
                        <i class="bi bi-arrow-repeat"></i> ซิงค์ข้อมูลการเช่า
                    </button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table-custom">
                    <thead style="background: rgba(56, 189, 248, 0.05);">
                        <tr>
                            <th>ผู้ใช้งาน (Tenant)</th>
                            <th>เครื่องที่เช่า</th>
                            <th>เวลาเริ่ม</th>
                            <th>เวลาสิ้นสุด</th>
                            <th>ราคาที่จ่าย</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($allRentals)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-5"><i class="bi bi-pc-display fs-3 d-block mb-2"></i>ไม่มีผู้เช่าในขณะนี้</td></tr>
                        <?php else: ?>
                            <?php foreach ($allRentals as $ar): ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold" style="color: var(--text-primary);">
                                            <i class="bi bi-person-check text-info me-1"></i>
                                            <?= htmlspecialchars($ar['tenant_username']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="color: var(--text-secondary); font-weight: 500;">
                                            <?= htmlspecialchars($ar['device_name'] ?? $ar['device_id']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-secondary small">
                                            <?= date('d/m/Y H:i:s', strtotime($ar['start_time'] ?? 'now')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="color: var(--warning); font-weight: 600; font-size: 0.85rem;">
                                            <i class="bi bi-hourglass-split"></i>
                                            <?= date('d/m/Y H:i:s', strtotime($ar['end_time'] ?? 'now')) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span style="color: var(--success); font-weight: 600; font-size: 0.9rem;">
                                            <?= number_format($ar['price_paid'] ?? 0, 2) ?> พ้อยท์
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <!-- ═══════════ MODALS ═══════════ -->
    
    <!-- Edit Points Modal -->
    <div class="modal fade" id="pointsModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" style="color: var(--success);"><i class="bi bi-wallet2"></i> แก้ไขพ้อยท์ </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" style="opacity: 0.5;"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_points">
                        <input type="hidden" name="username" id="points_username">
                        <div class="mb-3">
                            <label class="form-label">ผู้ใช้งาน</label>
                            <input type="text" class="form-control" id="points_username_disp" disabled>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">พ้อยท์จำนวนใหม่ (แทนที่ของเดิม)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-secondary text-secondary" style="border-right: none;" ><i class="bi bi-coin"></i></span>
                                <input type="number" class="form-control" name="points" id="points_amount" step="0.01" required style="border-left: none; padding-left: 0;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn-modal-action btn-modal-success"><i class="bi bi-save"></i> บันทึกข้อมูล</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div class="modal fade" id="passwordModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" style="color: var(--warning);"><i class="bi bi-key"></i> เปลี่ยนรหัสผ่าน</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" style="opacity: 0.5;"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit_password">
                        <input type="hidden" name="username" id="password_username">
                        <div class="mb-3">
                            <label class="form-label">ผู้ใช้งาน</label>
                            <input type="text" class="form-control" id="password_username_disp" disabled>
                        </div>
                        <div class="mb-4">
                            <label class="form-label">รหัสผ่านใหม่</label>
                            <div class="input-group">
                                <span class="input-group-text bg-transparent border-secondary text-secondary" style="border-right: none;"><i class="bi bi-lock"></i></span>
                                <input type="text" class="form-control" name="new_password" required minlength="4" placeholder="ขั้นต่ำ 4 ตัวอักษร" style="border-left: none; padding-left: 0;">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn-modal-action btn-modal-warning"><i class="bi bi-check-circle"></i> เปลี่ยนรหัสผ่าน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-danger">
                <form method="POST">
                    <div class="modal-header bg-danger">
                        <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill"></i> ยืนยันการลบผู้ใช้</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" style="opacity: 0.8;"></button>
                    </div>
                    <div class="modal-body text-center p-4">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="username" id="delete_username">
                        
                        <div class="mb-3" style="font-size: 3rem; color: var(--danger);">
                            <i class="bi bi-person-x"></i>
                        </div>
                        
                        <p style="font-size: 1.1rem; margin-bottom: 0.5rem; color: var(--text-primary);">
                            คุณแน่ใจหรือไม่ว่าต้องการลบ <strong id="delete_username_disp" style="color: var(--danger); font-size: 1.2rem;"></strong> ?
                        </p>
                        <p style="color: var(--text-muted); font-size: 0.9rem;">
                            การกระทำนี้จะลบข้อมูลถาวร พ้อยท์และประวัติทั้งหมดจะสูญหาย
                        </p>
                    </div>
                    <div class="modal-footer d-flex justify-content-center" style="border-top: none; padding-top: 0; padding-bottom: 1.5rem;">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal" style="min-width: 120px;">ยกเลิก</button>
                        <button type="submit" class="btn-modal-action btn-modal-danger" style="min-width: 120px;"><i class="bi bi-trash"></i> ลบถาวร</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const pointsModal = new bootstrap.Modal(document.getElementById('pointsModal'));
        const passwordModal = new bootstrap.Modal(document.getElementById('passwordModal'));
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));

        function openPointsModal(username, currentPoints) {
            document.getElementById('points_username').value = username;
            document.getElementById('points_username_disp').value = username;
            document.getElementById('points_amount').value = currentPoints;
            pointsModal.show();
        }

        function openPasswordModal(username) {
            document.getElementById('password_username').value = username;
            document.getElementById('password_username_disp').value = username;
            passwordModal.show();
        }

        function confirmDelete(username) {
            document.getElementById('delete_username').value = username;
            document.getElementById('delete_username_disp').textContent = username;
            deleteModal.show();
        }
        
        // Auto dismiss alert after 8s
        const alertEl = document.querySelector('.alert-custom');
        if (alertEl) {
            setTimeout(() => {
                alertEl.style.transition = 'opacity 0.5s, transform 0.5s';
                alertEl.style.opacity = '0';
                alertEl.style.transform = 'translateY(-10px)';
                setTimeout(() => alertEl.remove(), 500);
            }, 8000);
        }
    </script>
</body>
</html>
