<?php
// broker/dashboard.php - User Dashboard
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/file_helper.php';

$username = require_broker_user();
$config = load_json(__DIR__ . '/data/config.json') ?: [];
$users = load_json(__DIR__ . '/data/users.json') ?: [];

$points = number_format(floatval($users[$username]['points'] ?? 0), 2);

// Theme & Branding
$shopName = $config['shop_name'] ?? 'Premium Rental';
$shopLogo = $config['shop_logo'] ?? '';
$themeAccent = $config['theme_accent'] ?? '#6366f1';
$announcement = $config['announcement'] ?? '';
$announcementType = $config['announcement_type'] ?? 'info';
$contactDiscord = $config['contact_discord'] ?? '';
$contactLine = $config['contact_line'] ?? '';
$contactFacebook = $config['contact_facebook'] ?? '';
$operatingHours = $config['operating_hours'] ?? '24 ชั่วโมง';

// Generate lighter/darker variants from hex
function hexToHsl($hex) {
    $hex = ltrim($hex, '#');
    $r = hexdec(substr($hex, 0, 2)) / 255;
    $g = hexdec(substr($hex, 2, 2)) / 255;
    $b = hexdec(substr($hex, 4, 2)) / 255;
    $max = max($r, $g, $b); $min = min($r, $g, $b);
    $l = ($max + $min) / 2;
    if ($max == $min) { $h = $s = 0; }
    else {
        $d = $max - $min;
        $s = $l > 0.5 ? $d / (2 - $max - $min) : $d / ($max + $min);
        switch ($max) {
            case $r: $h = (($g - $b) / $d + ($g < $b ? 6 : 0)) / 6; break;
            case $g: $h = (($b - $r) / $d + 2) / 6; break;
            case $b: $h = (($r - $g) / $d + 4) / 6; break;
        }
    }
    return [round($h * 360), round($s * 100), round($l * 100)];
}
[$h, $s, $l] = hexToHsl($themeAccent);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าร้านเช่า — Broker Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Noto+Sans+Thai:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-primary: #0a0e17;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.7);
            --bg-input: rgba(15, 23, 42, 0.8);
            --border-subtle: hsla(<?= $h ?>, <?= $s ?>%, <?= $l ?>%, 0.15);
            --border-glow: hsla(<?= $h ?>, <?= $s ?>%, <?= $l ?>%, 0.4);
            --accent-primary: hsl(<?= $h ?>, <?= min($s + 10, 100) ?>%, <?= min($l + 15, 85) ?>%);
            --accent-secondary: <?= $themeAccent ?>;
            --accent-gradient: linear-gradient(135deg, hsl(<?= $h ?>, <?= min($s + 10, 100) ?>%, <?= min($l + 15, 85) ?>%), <?= $themeAccent ?>, hsl(<?= $h ?>, <?= $s ?>%, <?= max($l - 10, 20) ?>%));
            --accent-glow: hsla(<?= $h ?>, <?= $s ?>%, <?= $l ?>%, 0.25);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --success: #34d399;
            --warning: #fbbf24;
            --danger: #f87171;
            --info: #38bdf8;
            --radius-md: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        body { font-family: 'Inter', 'Noto Sans Thai', -apple-system, sans-serif; background: var(--bg-primary); color: var(--text-primary); }
        body::before, body::after {
            content: ''; position: fixed; border-radius: 50%; filter: blur(120px); opacity: 0.15; z-index: -1; animation: floatOrb 20s ease-in-out infinite;
        }
        body::before { width: 600px; height: 600px; background: var(--accent-secondary); top: -200px; left: -100px; }
        body::after { width: 500px; height: 500px; background: #7c3aed; bottom: -150px; right: -100px; animation-delay: -10s; }
        @keyframes floatOrb { 0%, 100% { transform: translate(0,0) scale(1); } 50% { transform: translate(30px, -30px) scale(0.95); } }
        
        .top-nav { background: rgba(10, 14, 23, 0.85); backdrop-filter: blur(20px); border-bottom: 1px solid var(--border-subtle); padding: 0.8rem 0; position: sticky; top: 0; z-index: 100; }
        .nav-brand { font-weight: 800; font-size: 1.25rem; background: var(--accent-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent; text-decoration: none; }
        
        .nav-tabs { border-bottom: none; gap: 10px; margin-bottom: 25px; flex-wrap: nowrap; overflow-x: auto; padding-bottom: 5px; -webkit-overflow-scrolling: touch; }
        .nav-tabs::-webkit-scrollbar { display: none; }
        .nav-tabs .nav-link { color: var(--text-secondary); border: 1px solid var(--border-subtle); border-radius: 8px; padding: 0.6rem 1rem; transition: var(--transition); background: rgba(255,255,255,0.03); font-weight: 500; font-size: 0.9rem; white-space: nowrap; }
        .nav-tabs .nav-link:hover { color: var(--text-primary); border-color: var(--accent-primary); background: var(--accent-glow); }
        .nav-tabs .nav-link.active { background: var(--accent-gradient); color: #fff; border: none; box-shadow: 0 4px 15px var(--accent-glow); }
        
        .glass-card { background: var(--bg-card); backdrop-filter: blur(16px); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.5rem; margin-bottom: 1.5rem; transition: var(--transition); }
        .glass-card:hover { border-color: var(--border-glow); box-shadow: 0 4px 20px rgba(0,0,0,0.5), 0 0 15px var(--accent-glow); }
        .glass-card-header { font-weight: 700; font-size: 1.1rem; border-bottom: 1px solid var(--border-subtle); padding-bottom: 1rem; margin-bottom: 1rem; color: var(--info); display: flex; align-items: center; justify-content: space-between; }
        
        .machine-box { background: rgba(15, 23, 42, 0.6); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; transition: var(--transition); height: 100%; display: flex; flex-direction: column; }
        .machine-box:hover { transform: translateY(-4px); border-color: var(--accent-primary); box-shadow: 0 8px 25px rgba(0,0,0,0.5); background: rgba(30, 41, 59, 0.8); }
        .status-badge { padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 700; border: 1px solid; }
        .bg-available { background: rgba(52, 211, 153, 0.1); color: var(--success); border-color: rgba(52, 211, 153, 0.3); }
        .bg-rented { background: rgba(248, 113, 113, 0.1); color: var(--danger); border-color: rgba(248, 113, 113, 0.3); }
        
        .btn-primary { background: var(--accent-gradient); border: none; color: #fff; font-weight: 600; padding: 0.5rem 1rem; border-radius: 8px; transition: var(--transition); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px var(--accent-glow); color: #fff; }
        .btn-primary:active { transform: translateY(0); }
        .btn-primary:disabled { background: #334155; opacity: 0.7; transform: none; box-shadow: none; color: #94a3b8; }
        
        .btn-success { background: linear-gradient(135deg, #34d399, #10b981); border: none; font-weight: 600; color: #fff;}
        .btn-success:hover { box-shadow: 0 5px 15px rgba(52, 211, 153, 0.4); transform: translateY(-2px); color: #fff;}
        
        .btn-danger { background: linear-gradient(135deg, #f87171, #ef4444); border: none; font-weight: 600; color: #fff;}
        .btn-danger:hover { box-shadow: 0 5px 15px rgba(248, 113, 113, 0.4); transform: translateY(-2px); color: #fff;}
        
        .form-control, .form-select { background: var(--bg-input); border: 1px solid var(--border-subtle); color: var(--text-primary); border-radius: 8px; padding: 0.7rem 1rem; }
        .form-control:focus, .form-select:focus { background: var(--bg-input); border-color: var(--accent-primary); color: #fff; box-shadow: 0 0 0 3px var(--accent-glow); }
        
        .table { color: var(--text-primary); margin-bottom: 0; }
        .table th { background: rgba(15, 23, 42, 0.6); color: var(--text-secondary); border-bottom: 1px solid var(--border-subtle); font-weight: 600; font-size: 0.85rem; text-transform: uppercase; white-space: nowrap; }
        .table td { border-bottom: 1px solid rgba(255,255,255,0.05); background: transparent; vertical-align: middle; font-size: 0.9rem; }
        .table tbody tr:hover td { background: rgba(99, 102, 241, 0.05); }
        
        .nav-points { background: rgba(56, 189, 248, 0.15); border: 1px solid rgba(56, 189, 248, 0.3); color: var(--info); padding: 0.4rem 1rem; border-radius: 20px; font-weight: 700; font-size: 0.9rem; margin-right: 15px; display: inline-flex; align-items: center; gap: 6px; }
        
        .modal-content { background: var(--bg-secondary); border: 1px solid var(--border-subtle); border-radius: 16px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); }
        .modal-header { border-bottom: 1px solid rgba(255,255,255,0.05); }
        .modal-footer { border-top: 1px solid rgba(255,255,255,0.05); }
        
        .rental-card { background: rgba(15, 23, 42, 0.5); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 1.25rem; transition: var(--transition); }
        .rental-card:hover { border-color: var(--info); box-shadow: 0 8px 25px rgba(56, 189, 248, 0.15); }
    </style>
</head>
<body>

<nav class="top-nav">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <a class="nav-brand" href="#" style="display:flex; align-items:center; gap:8px;">
            <?php if (!empty($shopLogo)): ?>
                <img src="<?= htmlspecialchars($shopLogo) ?>" alt="Logo" style="width:28px; height:28px; border-radius:6px; object-fit:cover;" onerror="this.style.display='none'; this.nextElementSibling.style.display='inline-block';">
                <i class="bi bi-rocket-takeoff-fill text-info" style="display:none;"></i>
            <?php else: ?>
                <i class="bi bi-rocket-takeoff-fill text-info"></i>
            <?php endif; ?>
            <?= htmlspecialchars($shopName) ?>
        </a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3 fw-medium d-none d-sm-inline"><i class="bi bi-person-circle text-secondary"></i> <?= htmlspecialchars($username) ?></span>
            <span class="nav-points" id="navPoints"><i class="bi bi-stars"></i> <?= $points ?> พ้อยท์</span>
            <button class="btn btn-sm btn-outline-danger" onclick="logout()" title="ออกจากระบบ" style="border-radius: 8px;"><i class="bi bi-box-arrow-right"></i></button>
        </div>
    </div>
</nav>

<div class="container mt-4 mb-5">

    <?php if (!empty($announcement)): ?>
    <?php
        $annColors = [
            'info'    => ['bg' => 'rgba(56, 189, 248, 0.1)', 'border' => 'rgba(56, 189, 248, 0.3)', 'color' => '#38bdf8', 'icon' => 'info-circle-fill'],
            'success' => ['bg' => 'rgba(52, 211, 153, 0.1)', 'border' => 'rgba(52, 211, 153, 0.3)', 'color' => '#34d399', 'icon' => 'check-circle-fill'],
            'warning' => ['bg' => 'rgba(251, 191, 36, 0.1)', 'border' => 'rgba(251, 191, 36, 0.3)', 'color' => '#fbbf24', 'icon' => 'exclamation-triangle-fill'],
            'danger'  => ['bg' => 'rgba(248, 113, 113, 0.1)', 'border' => 'rgba(248, 113, 113, 0.3)', 'color' => '#f87171', 'icon' => 'exclamation-octagon-fill'],
        ];
        $ann = $annColors[$announcementType] ?? $annColors['info'];
    ?>
    <div class="mb-4 p-3 d-flex align-items-center gap-2" style="background: <?= $ann['bg'] ?>; border: 1px solid <?= $ann['border'] ?>; border-radius: 12px; color: <?= $ann['color'] ?>; font-weight: 600; font-size: 0.9rem; animation: fadeInUp 0.5s ease-out;">
        <i class="bi bi-<?= $ann['icon'] ?>" style="font-size: 1.1rem;"></i>
        <span><?= htmlspecialchars($announcement) ?></span>
    </div>
    <?php endif; ?>
    
    <div class="nav-tabs d-flex">
        <button class="nav-link active" onclick="switchTab('machines', this)"><i class="bi bi-pc-display"></i> เครื่องทั้งหมด</button>
        <button class="nav-link" onclick="switchTab('my_rentals', this)"><i class="bi bi-play-circle-fill"></i> เครื่องที่เช่าอยู่</button>
        <button class="nav-link" onclick="switchTab('topup', this)"><i class="bi bi-wallet2"></i> เติมเงิน</button>
        <button class="nav-link" onclick="switchTab('history', this)"><i class="bi bi-journal-text"></i> ประวัติ</button>
    </div>

    <div id="alertMsg" class="alert d-none" style="border-radius: 12px; font-weight: 500;"></div>

    <!-- Machines Tab -->
    <div id="tab_machines" class="tab-section">
        <h5 class="mb-4 fw-bold" style="color: var(--text-primary);"><i class="bi bi-grid-fill text-info me-2"></i> เลือกเครื่องที่ต้องการเช่า</h5>
        <div class="row g-4" id="machinesList">
            <div class="col-12 text-center text-secondary py-5"><i class="spinner-border text-info"></i> กำลังโหลดข้อมูล...</div>
        </div>
    </div>

    <!-- My Rentals Tab -->
    <div id="tab_my_rentals" class="tab-section d-none">
        <h5 class="mb-4 fw-bold" style="color: var(--text-primary);"><i class="bi bi-collection-play-fill text-success me-2"></i> เครื่องของฉัน</h5>
        <div class="row g-4" id="myRentalsList">
            <div class="col-12 text-center text-secondary py-5"><i class="spinner-border text-success"></i> กำลังโหลดข้อมูล...</div>
        </div>
    </div>

    <!-- Topup Tab -->
    <div id="tab_topup" class="tab-section d-none">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="glass-card">
                    <div class="glass-card-header text-warning">
                        <span><i class="bi bi-wallet-fill"></i> เติมเงินด้วยซองอั่งเปา TrueMoney</span>
                    </div>
                    <form id="topupForm" onsubmit="handleTopup(event)">
                        <div class="mb-4">
                            <label class="form-label text-secondary small mb-2">ลิงก์ซองของขวัญ (Angpao Link)</label>
                            <div class="input-group">
                                <span class="input-group-text border-secondary text-secondary" style="background: rgba(255,255,255,0.05);"><i class="bi bi-link-45deg"></i></span>
                                <input type="url" name="gift" class="form-control" placeholder="https://gift.truemoney.com/campaign/?v=..." required>
                            </div>
                        </div>
                        <?php if (floatval($config['truemoney_fee'] ?? 0) > 0): ?>
                            <div class="mb-4 p-3 rounded" style="background: rgba(251, 191, 36, 0.1); border: 1px dashed rgba(251, 191, 36, 0.3);">
                                <small class="text-warning"><i class="bi bi-exclamation-triangle-fill me-1"></i> ระบบจะหักค่าธรรมเนียม <?= floatval($config['truemoney_fee']) ?>% จากยอดที่เติม</small>
                            </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary w-100 py-2" id="btnTopup"><i class="bi bi-check-circle-fill me-1"></i> ยืนยันการเติมเงิน</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- History Tab -->
    <div id="tab_history" class="tab-section d-none">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="glass-card h-100 mb-0 p-0 overflow-hidden">
                    <div class="glass-card-header mb-0 border-0 pt-3 px-4 text-info">
                        <span><i class="bi bi-clock-history"></i> ประวัติการเช่าเครื่อง</span>
                    </div>
                    <div class="table-responsive px-2 pb-2">
                        <table class="table table-borderless table-custom m-0">
                            <thead>
                                <tr>
                                    <th>วันที่/เวลา</th>
                                    <th>รายการ</th>
                                    <th class="text-end">ยอดพ้อยท์</th>
                                </tr>
                            </thead>
                            <tbody id="historyRentList">
                                <tr><td colspan="3" class="text-center py-4"><i class="spinner-border spinner-border-sm text-info"></i> กำลังโหลด...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="glass-card h-100 mb-0 p-0 overflow-hidden">
                    <div class="glass-card-header mb-0 border-0 pt-3 px-4 text-success">
                        <span><i class="bi bi-cash-coin"></i> ประวัติการเติมเงิน & แต้ม</span>
                    </div>
                    <div class="table-responsive px-2 pb-2">
                        <table class="table table-borderless table-custom m-0">
                            <thead>
                                <tr>
                                    <th>วันที่/เวลา</th>
                                    <th>จำนวน (บาท)</th>
                                    <th class="text-end">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody id="historyTopupList">
                                <tr><td colspan="3" class="text-center py-4"><i class="spinner-border spinner-border-sm text-success"></i> กำลังโหลด...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Shop Info Footer -->
    <?php if (!empty($contactDiscord) || !empty($contactLine) || !empty($contactFacebook) || !empty($operatingHours)): ?>
    <div class="mt-4 p-3 rounded d-flex flex-wrap align-items-center justify-content-center gap-3" style="background: var(--bg-card); border: 1px solid var(--border-subtle); border-radius: 12px; font-size: 0.82rem;">
        <?php if (!empty($operatingHours)): ?>
            <span class="text-secondary"><i class="bi bi-clock text-info me-1"></i> <?= htmlspecialchars($operatingHours) ?></span>
            <span class="text-secondary d-none d-sm-inline">|</span>
        <?php endif; ?>
        <?php if (!empty($contactDiscord)): ?>
            <a href="<?= htmlspecialchars($contactDiscord) ?>" target="_blank" class="text-decoration-none" style="color: #5865F2;"><i class="bi bi-discord me-1"></i>Discord</a>
        <?php endif; ?>
        <?php if (!empty($contactLine)): ?>
            <a href="https://line.me/R/ti/p/<?= htmlspecialchars($contactLine) ?>" target="_blank" class="text-decoration-none" style="color: #06C755;"><i class="bi bi-chat-fill me-1"></i>Line</a>
        <?php endif; ?>
        <?php if (!empty($contactFacebook)): ?>
            <a href="<?= htmlspecialchars($contactFacebook) ?>" target="_blank" class="text-decoration-none" style="color: #1877F2;"><i class="bi bi-facebook me-1"></i>Facebook</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<!-- Rent Modal -->
<div class="modal fade" id="rentModal" tabindex="-1" data-bs-theme="dark">
    <div class="modal-dialog">
        <div class="modal-content bg-dark text-white border-secondary">
            <form id="rentForm" onsubmit="handleRent(event)">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="rentModalTitle">เช่าเครื่อง</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="device_id" id="rentDeviceId">
                    
                    <div class="mb-3">
                        <label class="form-label">เลือกแพ็กเกจ (รวมค่าบริการแล้ว)</label>
                        <select name="duration_type" id="rentDurationType" class="form-select bg-dark text-white border-secondary" required onchange="updateRentTotal()">
                            <option value="">-- เลือกแพ็กเกจ --</option>
                        </select>
                    </div>
                    
                    <div class="mb-3" id="durationValueContainer" style="display:none;">
                        <label class="form-label">จำนวน</label>
                        <input type="number" name="duration_value" id="rentDurationValue" class="form-control" value="1" min="1" required onchange="updateRentTotal()">
                    </div>
                    
                    <hr class="border-secondary">
                    <div class="d-flex justify-content-between fs-5 fw-bold text-info">
                        <span>ยอดชำระ:</span>
                        <span id="rentTotal">0.00 พ้อยท์</span>
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary" id="btnConfirmRent">ยืนยันการเช่า</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Remote Modal -->
<div id="remoteOverlay" style="display:none; position:fixed; inset:0; z-index:9999; background:var(--bg-primary);">
        <!-- Header -->
        <div id="rv-header" style="display:flex; justify-content:space-between; align-items:center; padding:12px 20px; background:var(--bg-card); backdrop-filter:blur(16px); border-bottom:1px solid var(--border-subtle); z-index:10; position:relative; box-shadow: 0 4px 20px rgba(0,0,0,0.5);">
            <div style="display:flex; align-items:center; gap:12px;">
                <button onclick="closeRemoteViewer()" class="btn btn-sm btn-danger fw-bold" style="border-radius:8px; padding:6px 14px; box-shadow: 0 4px 10px rgba(248, 113, 113, 0.4); border:none;"><i class="bi bi-x-lg"></i> ปิด</button>
                <span id="rv-device-label" style="color:var(--text-primary); font-weight:700; font-size:1.05rem;">Connecting...</span>
            </div>
            <div style="display:flex; align-items:center; gap:12px;">
                <button id="rv-pc-mode-btn" onclick="rvTogglePcMode()" class="btn btn-sm" style="background:rgba(99, 102, 241, 0.15); border:1px solid var(--border-subtle); color:var(--accent-primary); padding:6px 14px; border-radius:8px; font-weight:600; white-space:nowrap; transition:var(--transition);"><i class="bi bi-display"></i> <span id="rv-pc-mode-label">โหมดคอม</span></button>
                <div style="display:flex; align-items:center; gap:6px; background:rgba(0,0,0,0.3); padding:6px 12px; border-radius:20px; border:1px solid rgba(255,255,255,0.05);">
                    <span id="rv-conn-dot" style="width:10px;height:10px;border-radius:50%;background:var(--warning);display:inline-block;box-shadow: 0 0 8px var(--warning);"></span>
                    <span id="rv-conn-text" style="color:var(--text-secondary); font-size:0.85rem; font-weight:600;">Connecting</span>
                </div>
                <div style="display:flex; align-items:center; gap:10px; background:var(--bg-input); padding:6px 14px; border-radius:20px; border:1px solid var(--border-subtle);">
                    <span id="rv-fps" style="color:var(--info); font-size:0.85rem; font-weight:700;">0 FPS</span>
                    <span style="color:var(--text-secondary);">|</span>
                    <span id="rv-latency" style="color:var(--text-secondary); font-size:0.85rem; font-weight:600;">--ms</span>
                </div>
            </div>
        </div>

        <!-- Canvas wrapper -->
        <div id="rv-canvas-wrap" style="position:absolute; top:60px; bottom:0; left:0; right:0; overflow:hidden; display:flex; align-items:center; justify-content:center; background:var(--bg-primary);">
            <canvas id="rv-canvas" style="max-width:100%; max-height:100%; object-fit:contain; box-shadow: 0 0 40px rgba(0,0,0,0.8);"></canvas>
        </div>

        <!-- Touch cursor for mobile -->
        <div id="rv-touch-cursor" style="position:fixed;width:24px;height:24px;background:url('data:image/svg+xml,<svg xmlns=\'http://www.w3.org/2000/svg\' width=\'24\' height=\'24\' viewBox=\'0 0 24 24\'><path d=\'M3 3l12 11.2-5.8.5 3.3 5.3-2.9 1.8-3.3-5.3-4.3 3.2V3z\' fill=\'%23f1f5f9\' stroke=\'%230f172a\' stroke-width=\'1.5\'/></svg>') no-repeat;pointer-events:none;z-index:9999;display:none;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.8));"></div>

        <!-- Mode indicator -->
        <div id="rv-mode-indicator" style="position:fixed;top:76px;left:50%;transform:translateX(-50%);background:var(--accent-gradient);color:white;padding:6px 18px;border-radius:20px;font-size:0.85rem;font-weight:700;z-index:10000;opacity:0;transition:opacity 0.3s cubic-bezier(0.4, 0, 0.2, 1);pointer-events:none;box-shadow: 0 4px 15px var(--accent-glow);"></div>

        <!-- Mobile toolbar -->
        <div id="rv-mobile-bar" style="display:none; position:fixed; bottom:0; left:0; right:0; background:var(--bg-card); backdrop-filter:blur(20px); border-top:1px solid var(--border-subtle); padding:10px; padding-bottom:max(10px, env(safe-area-inset-bottom)); z-index:10000; flex-direction:column; gap:8px;">
            <!-- Quick Keys Row -->
            <div class="rv-quick-keys">
                <button class="rv-mbtn" onclick="rvSendQuickKey('Escape')">ESC</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('Tab')">TAB</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('Meta')">WIN</button>
                <button class="rv-mbtn" id="rv-l-shift" onclick="rvToggleLatch('Shift')">SHF</button>
                <button class="rv-mbtn" id="rv-l-ctrl" onclick="rvToggleLatch('Control')">CRL</button>
                <button class="rv-mbtn" id="rv-l-alt" onclick="rvToggleLatch('Alt')">ALT</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('Delete')">DEL</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('ArrowLeft')">←</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('ArrowUp')">↑</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('ArrowDown')">↓</button>
                <button class="rv-mbtn" onclick="rvSendQuickKey('ArrowRight')">→</button>
            </div>
            <div style="display:flex; gap:6px; width:100%;">
                <button class="rv-mbtn active" id="rv-m-touch" onclick="rvSetMobileMode('touch')"> Trackpad</button>
                <button class="rv-mbtn" id="rv-m-drag" onclick="rvSetMobileMode('drag')"><i class="bi bi-hand-index-thumb"></i> Drag</button>
                <button class="rv-mbtn" onclick="rvMobileRightClick()"><i class="bi bi-mouse-fill"></i> R-Click</button>
                <button class="rv-mbtn" onclick="rvMobileKeyboard()">⌨️ KB</button>
            </div>
            <div style="display:flex; gap:6px; width:100%;">
                <button class="rv-mbtn" onclick="rvSendCtrlAltDel()"><i class="bi bi-key-fill"></i> CAD</button>
                <button class="rv-mbtn" onclick="rvZoomIn()"><i class="bi bi-search"></i>+</button>
                <button class="rv-mbtn" onclick="rvZoomOut()">-</button>
                <button class="rv-mbtn" onclick="rvZoomReset()">1:1</button>
            </div>
        </div>

        <!-- Hidden input for mobile keyboard -->
        <input type="text" id="rv-kb-input" style="position:fixed;top:-100px;left:0;width:1px;height:1px;opacity:0;font-size:16px;" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false">

        <style>
            .rv-mbtn {
                flex: 1; padding: 10px 4px; border-radius: 8px; border: 1px solid var(--border-subtle);
                background: var(--bg-input); color: var(--text-primary); font-size: 11px; font-weight:500; font-family: 'Inter', 'Noto Sans Thai', sans-serif;
                text-align: center; cursor: pointer; transition: var(--transition); white-space: nowrap;
            }
            .rv-mbtn.active { background: var(--accent-gradient); color: white; border-color: transparent; box-shadow: 0 4px 15px var(--accent-glow); }
            .rv-mbtn.latch.active { background: var(--accent-secondary); border-color: var(--accent-primary); color: #fff; }
            .rv-mbtn:active { transform: translateY(2px); }
            
            .rv-quick-keys { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 4px; margin-bottom: 4px; -webkit-overflow-scrolling: touch; }
            .rv-quick-keys::-webkit-scrollbar { display: none; }
            .rv-quick-keys .rv-mbtn { flex: 0 0 auto; min-width: 50px; font-weight: 700; background: rgba(255,255,255,0.05); }
        </style>
    </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let currentMachines = {};
let rentPrices = {};

function showAlert(msg, isSuccess = true) {
    const box = document.getElementById('alertMsg');
    box.className = `alert alert-${isSuccess ? 'success' : 'danger'} d-block`;
    box.innerHTML = `<i class="bi bi-${isSuccess ? 'check' : 'x'}-circle-fill"></i> ${msg}`;
    setTimeout(() => { box.className = 'alert d-none'; }, 5000);
}

function updatePoints(points) {
    document.getElementById('navPoints').innerHTML = `<i class="bi bi-coin"></i> ${points} พ้อยท์`;
}

function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-section').forEach(el => el.classList.add('d-none'));
    const tabEl = document.getElementById('tab_' + tabId);
    if(tabEl) {
        tabEl.classList.remove('d-none');
        tabEl.style.animation = 'none';
        tabEl.offsetHeight; // trigger reflow
        tabEl.style.animation = 'fadeInUp 0.5s ease-out';
    }
    document.querySelectorAll('.nav-link').forEach(el => el.classList.remove('active'));
    if(btn) btn.classList.add('active');
    else if(event && event.target) {
        if(event.target.classList.contains('nav-link')) event.target.classList.add('active');
        else if(event.target.closest('.nav-link')) event.target.closest('.nav-link').classList.add('active');
    }
    
    if (tabId === 'machines') loadMachines();
    if (tabId === 'my_rentals') loadMyRentals();
    if (tabId === 'history') loadHistory();
}

async function loadHistory() {
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: new URLSearchParams({action: 'get_history'}) });
        const data = await res.json();
        
        if (data.status === 'success') {
            const rList = document.getElementById('historyRentList');
            let rHtml = '';
            if (!data.history || data.history.length === 0) {
                rHtml = '<tr><td colspan="3" class="text-center text-secondary py-3">ไม่มีประวัติการเช่า</td></tr>';
            } else {
                data.history.forEach(h => {
                    rHtml += `<tr>
                        <td class="small text-secondary">${h.created_at}</td>
                        <td class="small text-info">${h.note}</td>
                        <td class="text-end fw-bold text-white">-${h.amount.toFixed(2)}</td>
                    </tr>`;
                });
            }
            rList.innerHTML = rHtml;

            const tList = document.getElementById('historyTopupList');
            let tHtml = '';
            if (!data.topups || data.topups.length === 0) {
                tHtml = '<tr><td colspan="3" class="text-center text-secondary py-3">ไม่มีประวัติการเติมเงิน</td></tr>';
            } else {
                data.topups.forEach(t => {
                    const badge = t.status === 'success' ? '<span class="badge bg-success">สำเร็จ</span>' : 
                                 (t.status === 'failed' ? `<span class="badge bg-danger" title="${t.note}">ล้มเหลว</span>` : 
                                 `<span class="badge bg-secondary">${t.status}</span>`);
                    tHtml += `<tr>
                        <td class="small text-secondary">${t.created_at}</td>
                        <td class="small text-white fw-bold">${t.amount.toFixed(2)}</td>
                        <td class="text-end">${badge}</td>
                    </tr>`;
                });
            }
            tList.innerHTML = tHtml;
        }
    } catch (e) {
        document.getElementById('historyRentList').innerHTML = '<tr><td colspan="3" class="text-center text-danger">Connection Error</td></tr>';
        document.getElementById('historyTopupList').innerHTML = '<tr><td colspan="3" class="text-center text-danger">Connection Error</td></tr>';
    }
}

async function loadMachines() {
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: new URLSearchParams({action: 'get_machines'}) });
        const data = await res.json();
        
        const list = document.getElementById('machinesList');
        if (data.status !== 'success' || !data.machines) {
            list.innerHTML = `<div class="col-12 text-center text-danger py-4">${data.message || 'โหลดข้อมูลไม่สำเร็จ'}</div>`;
            return;
        }

        if (data.machines.length === 0) {
            list.innerHTML = '<div class="col-12 text-center text-secondary py-5">ยังไม่มีเครื่องพร้อมใช้งาน</div>';
            return;
        }

        let html = '';
        const fmtPrice = (v) => { const n = parseFloat(v); return n % 1 === 0 ? n.toFixed(0) : n.toFixed(2); };
        data.machines.forEach(m => {
            currentMachines[m.device_id] = m;
            const isAvail = m.status === 'available';
            const badgeClass = isAvail ? 'bg-available' : 'bg-rented';
            const statusText = isAvail ? 'ว่าง' : (m.status === 'rented' ? 'ไม่ว่าง' : 'ปรับปรุง');
            const specs = m.specs || {};
            
            html += `
            <div class="col-md-6 col-lg-4">
                <div class="machine-box">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0 fw-bold text-info" style="font-size:1.15rem;"><i class="bi bi-display me-1"></i> ${m.name}</h5>
                        <span class="status-badge ${badgeClass}">${statusText}</span>
                    </div>
                    
                    <div class="mb-3 p-2 rounded" style="background: rgba(99, 102, 241, 0.06); border: 1px solid rgba(99, 102, 241, 0.15); border-radius: 10px !important;">
                        <div class="row g-2" style="font-size: 0.8rem;">
                            <div class="col-6 d-flex align-items-center gap-2">
                                <i class="bi bi-cpu text-info" style="font-size:0.9rem;"></i>
                                <span class="text-secondary">CPU</span>
                                <span class="text-white fw-medium ms-auto" style="font-size:0.75rem;">${specs.cpu || '-'}</span>
                            </div>
                            <div class="col-6 d-flex align-items-center gap-2">
                                <i class="bi bi-gpu-card text-warning" style="font-size:0.9rem;"></i>
                                <span class="text-secondary">GPU</span>
                                <span class="text-white fw-medium ms-auto" style="font-size:0.75rem;">${specs.gpu || '-'}</span>
                            </div>
                            <div class="col-6 d-flex align-items-center gap-2">
                                <i class="bi bi-memory text-success" style="font-size:0.9rem;"></i>
                                <span class="text-secondary">RAM</span>
                                <span class="text-white fw-medium ms-auto" style="font-size:0.75rem;">${specs.ram || '-'}</span>
                            </div>
                            <div class="col-6 d-flex align-items-center gap-2">
                                <i class="bi bi-device-ssd text-danger" style="font-size:0.9rem;"></i>
                                <span class="text-secondary">SSD</span>
                                <span class="text-white fw-medium ms-auto" style="font-size:0.75rem;">${specs.ssd || '-'}</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mb-3 flex-wrap">
                        <div class="text-center flex-fill p-2 rounded" style="background: rgba(56, 189, 248, 0.08); border: 1px solid rgba(56, 189, 248, 0.2); border-radius: 8px !important; min-width: 80px;">
                            <div class="text-secondary" style="font-size:0.65rem; text-transform:uppercase; letter-spacing:0.5px;">รายชั่วโมง</div>
                            <div class="text-white fw-bold" style="font-size:0.95rem;">${fmtPrice(m.pricing.hourly)}</div>
                        </div>
                        <div class="text-center flex-fill p-2 rounded" style="background: rgba(52, 211, 153, 0.08); border: 1px solid rgba(52, 211, 153, 0.2); border-radius: 8px !important; min-width: 80px;">
                            <div class="text-secondary" style="font-size:0.65rem; text-transform:uppercase; letter-spacing:0.5px;">รายวัน</div>
                            <div class="text-white fw-bold" style="font-size:0.95rem;">${fmtPrice(m.pricing.daily)}</div>
                        </div>
                        <div class="text-center flex-fill p-2 rounded" style="background: rgba(251, 191, 36, 0.08); border: 1px solid rgba(251, 191, 36, 0.2); border-radius: 8px !important; min-width: 80px;">
                            <div class="text-secondary" style="font-size:0.65rem; text-transform:uppercase; letter-spacing:0.5px;">รายเดือน</div>
                            <div class="text-white fw-bold" style="font-size:0.95rem;">${fmtPrice(m.pricing.monthly || 0)}</div>
                        </div>
                    </div>
                    
                    <button class="btn btn-${isAvail ? 'primary' : 'secondary'} w-100 py-2 mt-auto" 
                            ${!isAvail ? 'disabled' : ''}
                            style="border-radius:10px;"
                            onclick="openRentModal('${m.device_id}')">
                        <i class="bi bi-cart-plus me-1"></i> เช่าเครื่องนี้
                    </button>
                </div>
            </div>`;
        });
        list.innerHTML = html;
        
    } catch (e) {
        document.getElementById('machinesList').innerHTML = '<div class="col-12 text-danger text-center">Connection Error</div>';
    }
}

async function loadMyRentals() {
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: new URLSearchParams({action: 'my_rentals'}) });
        const data = await res.json();
        
        if (data.points) updatePoints(data.points);
        
        const list = document.getElementById('myRentalsList');
        if (data.status !== 'success' || !data.rentals || data.rentals.length === 0) {
            list.innerHTML = `<div class="col-12 text-center text-secondary py-5">คุณยังไม่ได้เช่าเครื่องใดๆ</div>`;
            return;
        }

        let html = '';
        if(window.brokerTimerInterval) clearInterval(window.brokerTimerInterval);
        window.brokerTimersData = {};

        data.rentals.forEach(r => {
            const onlineBadge = r.device_online ? 
                '<span class="badge bg-success ms-2"><i class="bi bi-wifi"></i> Online</span>' : 
                '<span class="badge bg-danger ms-2"><i class="bi bi-wifi-off"></i> Offline</span>';
            
            let timerHtml = '';
            let hasTimer = r.timer && r.timer.targetTime;
            
            if (hasTimer) {
                window.brokerTimersData[r.device_id] = r.timer.targetTime;
            }
            
            const cKey = hasTimer ? (r.timer.control_key || '-') : '-';
            const cmdText = hasTimer ? (r.timer.commandText || 'ปิดเครื่อง') : 'รอคำสั่ง...';
            const endText = hasTimer ? r.end_time : '-';
            
            timerHtml = `
                <div class="mt-3 p-3 rounded" style="background: rgba(15, 23, 42, 0.4); border: 1px solid var(--border-subtle); opacity: ${hasTimer ? '1' : '0.6'}; transition: all 0.3s;">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-info fw-medium">
                            <i class="bi bi-alarm-fill me-1"></i> สั่งการอัตโนมัติ
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-secondary small">คำสั่ง: <span class="text-white">${cmdText}</span></span>
                        <span class="fw-bold fs-5" style="color: ${hasTimer ? 'var(--warning)' : 'var(--text-muted)'}; font-family: monospace;" id="broker-timer-${r.device_id}">--:--:--</span>
                    </div>
                </div>
            `;

            html += `
            <div class="col-md-6 col-xl-4 mb-3">
                <div class="rental-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom" style="border-color: rgba(255,255,255,0.05)!important;">
                        <div class="fw-bold text-info fs-5"><i class="bi bi-pc-display me-2"></i>${r.device_name}</div>
                        ${onlineBadge}
                    </div>
                    <div class="mb-3">
                        <p class="mb-1 text-secondary small"><i class="bi bi-hourglass-split me-1"></i> หมดเวลาเช่า</p>
                        <p class="mb-0 text-white fw-bold fs-6">${r.end_time}</p>
                    </div>
                    <div class="d-flex gap-2 mt-auto">
                        ${r.device_online ? `<button class="btn btn-primary flex-grow-1" style="border-radius:8px;" onclick="openRemoteViewer('${r.device_id}', '${r.remote_agent_id || r.device_id}', '${r.device_name}', '${r.remote_resolution || '1920x1080'}')"><i class="bi bi-display"></i> รีโมท</button>` : ''}
                        <button class="btn btn-success flex-grow-1" style="border-radius:8px;" onclick="controlDevice('${r.device_id}', 'POWER')"><i class="bi bi-power"></i> เปิด</button>
                        <button class="btn btn-danger flex-grow-1" style="border-radius:8px;" onclick="controlDevice('${r.device_id}', 'SHUTDOWN')"><i class="bi bi-power"></i> ปิด</button>
                    </div>
                    ${timerHtml}
                </div>
            </div>`;
        });
        list.innerHTML = html;
        
        window.brokerTimerInterval = setInterval(() => {
            const now = Date.now();
            for (const did in window.brokerTimersData) {
                const target = window.brokerTimersData[did];
                const el = document.getElementById('broker-timer-' + did);
                if (el) {
                    const diff = target - now;
                    if (diff <= 0) {
                        el.textContent = 'หมดเวลา';
                        el.style.color = '#dc3545';
                    } else {
                        const h = Math.floor(diff / 3600000);
                        const m = Math.floor((diff % 3600000) / 60000);
                        const s = Math.floor((diff % 60000) / 1000);
                        el.textContent = `${h.toString().padStart(2, '0')}:${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
                    }
                }
            }
        }, 1000);
    } catch (e) {
        document.getElementById('myRentalsList').innerHTML = '<div class="col-12 text-danger text-center">Connection Error</div>';
    }
}

function openRentModal(did) {
    const m = currentMachines[did];
    if (!m) return;
    
    document.getElementById('rentDeviceId').value = did;
    document.getElementById('rentModalTitle').textContent = `เช่าเครื่อง: ${m.name}`;
    
    rentPrices = m.pricing;
    const select = document.getElementById('rentDurationType');
    select.innerHTML = '<option value="">-- เลือกแพ็คเกจ --</option>';
    if (m.pricing.hourly > 0) select.innerHTML += `<option value="hour">รายชั่วโมง (${m.pricing.hourly.toFixed(2)} พ้อยท์/ชม.)</option>`;
    if (m.pricing.daily > 0) select.innerHTML += `<option value="day">รายวัน (${m.pricing.daily.toFixed(2)} พ้อยท์/วัน)</option>`;
    if (m.pricing.monthly > 0) select.innerHTML += `<option value="month">รายเดือน (${m.pricing.monthly.toFixed(2)} พ้อยท์/เดือน)</option>`;
    
    document.getElementById('durationValueContainer').style.display = 'none';
    document.getElementById('rentTotal').textContent = '0.00 พ้อยท์';
    
    new bootstrap.Modal(document.getElementById('rentModal')).show();
}

function updateRentTotal() {
    const type = document.getElementById('rentDurationType').value;
    const valStr = document.getElementById('rentDurationValue').value;
    const val = parseInt(valStr) || 1;
    
    if (!type) {
        document.getElementById('durationValueContainer').style.display = 'none';
        document.getElementById('rentTotal').textContent = '0.00 พ้อยท์';
        return;
    }
    
    document.getElementById('durationValueContainer').style.display = 'block';
    
    let base = 0;
    if (type === 'hour') base = rentPrices.hourly;
    if (type === 'day') base = rentPrices.daily;
    if (type === 'month') base = rentPrices.monthly;
    
    const total = base * val;
    document.getElementById('rentTotal').textContent = total.toFixed(2) + ' พ้อยท์';
}

async function handleRent(e) {
    e.preventDefault();
    const btn = document.getElementById('btnConfirmRent');
    btn.disabled = true;
    btn.innerHTML = 'กำลังทำรายการ...';
    
    const formData = new FormData(e.target);
    formData.append('action', 'rent');
    
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            showAlert(data.message, true);
            if (data.remaining_points) updatePoints(data.remaining_points);
            bootstrap.Modal.getInstance(document.getElementById('rentModal')).hide();
            loadMachines(); // Refresh lists
        } else {
            showAlert(data.message, false);
        }
    } catch (err) {
        showAlert('Connection error', false);
    }
    btn.disabled = false;
    btn.innerHTML = 'ยืนยันการเช่า';
}

async function controlDevice(did, state) {
    if (!confirm(`ยืนยันการสั่ง ${state} ?`)) return;
    
    try {
        const formData = new FormData();
        formData.append('action', 'control');
        formData.append('device_id', did);
        formData.append('state', state);
        
        const res = await fetch('api/local_api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            showAlert('ส่งคำสั่งสำเร็จ!', true);
        } else {
            showAlert(data.message || 'ส่งคำสั่งไม่สำเร็จ', false);
        }
    } catch (err) {
        showAlert('Connection error', false);
    }
}

async function handleTopup(e) {
    e.preventDefault();
    const btn = document.getElementById('btnTopup');
    btn.disabled = true;
    
    const formData = new FormData(e.target);
    formData.append('action', 'topup');
    
    try {
        const res = await fetch('api/local_api.php', { method: 'POST', body: formData });
        const data = await res.json();
        
        if (data.status === 'success') {
            showAlert(data.message, true);
            if (data.new_points) updatePoints(data.new_points);
            e.target.reset();
        } else {
            showAlert(data.message, false);
        }
    } catch (err) {
        showAlert('Connection error', false);
    }
    btn.disabled = false;
}


async function logout() {
    await fetch('api/local_api.php', { method: 'POST', body: new URLSearchParams({action: 'logout'}) });
    window.location.href = 'index.php';
}

// ============ Remote Viewer Logic ============
    const RV_API = 'api/local_api.php';
    // Smart mobile detection: exclude desktop OS (Windows/Mac/Linux) even if they report touch support
    const rvIsMobile = (() => {
        const ua = navigator.userAgent || '';
        const isDesktopOS = /Windows NT|Macintosh|Mac OS X|Linux x86|Linux i686|CrOS/.test(ua) && !/Android/.test(ua);
        if (isDesktopOS) return false;
        const hasTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);
        const isSmallScreen = window.matchMedia('(max-width: 1024px)').matches;
        const isCoarsePointer = window.matchMedia('(pointer: coarse)').matches;
        return hasTouch && (isSmallScreen || isCoarsePointer);
    })();

    let rvActive = false;
    let rvDeviceId = '';
    let rvAgentId = '';
    let rvCanvas, rvCtx;
    let rvRemoteW = 1920, rvRemoteH = 1080;
    let rvFrameCount = 0, rvLastFpsTime = 0, rvLastFrameTime = 0;
    let rvFetching = false;
    let rvFpsInterval = null, rvFrameLoop = null;
    let rvCursorX = 960, rvCursorY = 540;
    let rvMobileMode = 'touch';
    let rvCanvasZoom = 1;
    let rvCanvasOffX = 0, rvCanvasOffY = 0;
    let rvLatches = { Shift: false, Control: false, Alt: false };
    let rvTouchState = { active: false, startX: 0, startY: 0, startCX: 0, startCY: 0, lastX: 0, lastY: 0, startTime: 0, moved: false };
    let rvLongPressTimer = null;
    let rvPinchStartDist = 0, rvPinchStartZoom = 1;
    const RV_SENSITIVITY = 1.5;
    const RV_MAX_PARALLEL = 2; // Reduced to 2 to prevent rate-limiting on the main server
    const RV_TARGET_FPS = 15; // Target FPS (15 reqs/sec max)
    let rvActiveFetches = 0;
    let rvLastRenderedTime = 0;
    let rvLastFetchTime = 0;

    // Input queue
    let rvInputQueue = [];
    let rvSendingInput = false;

    function openRemoteViewer(did, agentId, deviceName, resolution = '1920x1080') {
        rvDeviceId = did;
        rvAgentId = agentId;
        rvActive = true;
        
        if (resolution && resolution.includes('x')) {
            const parts = resolution.split('x');
            rvRemoteW = parseInt(parts[0]) || 1920;
            rvRemoteH = parseInt(parts[1]) || 1080;
        }
        document.getElementById('remoteOverlay').style.display = 'block';
        document.getElementById('rv-device-label').textContent = deviceName || agentId;
        document.body.style.overflow = 'hidden';

        rvCanvas = document.getElementById('rv-canvas');
        rvCtx = rvCanvas.getContext('2d', { alpha: false, desynchronized: true });
        rvCanvas.width = rvRemoteW;
        rvCanvas.height = rvRemoteH;
        rvCursorX = rvRemoteW / 2;
        rvCursorY = rvRemoteH / 2;
        rvFrameCount = 0;
        rvLastFpsTime = Date.now();
        rvLastFrameTime = 0;
        rvCanvasZoom = 1;
        rvCanvasOffX = 0;
        rvCanvasOffY = 0;
        rvUpdateTransform();

        // Show mobile bar (respects PC mode preference)
        const rvPcMode = localStorage.getItem('rv_pc_mode') === '1';
        if (rvIsMobile && !rvPcMode) {
            document.getElementById('rv-mobile-bar').style.display = 'flex';
            document.getElementById('rv-canvas-wrap').style.bottom = '145px'; // Space for 3 rows
            document.getElementById('rv-touch-cursor').style.display = 'block';
            setTimeout(() => rvUpdateTouchCursor(), 500);
        } else {
            // PC mode or desktop: hide mobile bar, full canvas
            document.getElementById('rv-mobile-bar').style.display = 'none';
            document.getElementById('rv-canvas-wrap').style.bottom = '0';
            document.getElementById('rv-touch-cursor').style.display = 'none';
        }
        rvUpdatePcModeBtn();

        // Set up canvas cursor for desktop
        if (!rvIsMobile) {
            rvCanvas.style.cursor = "url('data:image/svg+xml,<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"16\" height=\"16\" viewBox=\"0 0 16 16\"><circle cx=\"8\" cy=\"8\" r=\"3\" fill=\"%23ff4444\" stroke=\"white\" stroke-width=\"1.5\" opacity=\"0.9\"/></svg>') 8 8, crosshair";
        }

        // Start frame loop
        rvDoFrameLoop();
        rvFpsInterval = setInterval(() => {
            const elapsed = (Date.now() - rvLastFpsTime) / 1000;
            document.getElementById('rv-fps').textContent = Math.round(rvFrameCount / elapsed) + ' FPS';
            rvFrameCount = 0;
            rvLastFpsTime = Date.now();
        }, 1000);

        // Attach event listeners
        rvAttachEvents();
    }

    function closeRemoteViewer() {
        rvActive = false;
        document.getElementById('remoteOverlay').style.display = 'none';
        document.body.style.overflow = '';
        if (rvFpsInterval) { clearInterval(rvFpsInterval); rvFpsInterval = null; }
        document.getElementById('rv-mobile-bar').style.display = 'none';
        document.getElementById('rv-touch-cursor').style.display = 'none';
        rvDetachEvents();
    }

    function rvTogglePcMode() {
        const current = localStorage.getItem('rv_pc_mode') === '1';
        const next = !current;
        localStorage.setItem('rv_pc_mode', next ? '1' : '0');
        if (next) {
            // PC mode: hide mobile bar, expand canvas
            document.getElementById('rv-mobile-bar').style.display = 'none';
            document.getElementById('rv-canvas-wrap').style.bottom = '0';
            document.getElementById('rv-touch-cursor').style.display = 'none';
        } else {
            // Touch mode: show mobile bar
            document.getElementById('rv-mobile-bar').style.display = 'flex';
            document.getElementById('rv-canvas-wrap').style.bottom = '145px';
            document.getElementById('rv-touch-cursor').style.display = 'block';
            setTimeout(() => rvUpdateTouchCursor(), 100);
        }
        rvUpdatePcModeBtn();
    }

    function rvUpdatePcModeBtn() {
        const isPcMode = localStorage.getItem('rv_pc_mode') === '1';
        const btn = document.getElementById('rv-pc-mode-btn');
        const label = document.getElementById('rv-pc-mode-label');
        if (!btn) return;
        if (isPcMode) {
            btn.style.background = 'var(--accent-gradient)';
            btn.style.borderColor = 'transparent';
            btn.style.color = '#ffffff';
            btn.style.boxShadow = '0 4px 15px var(--accent-glow)';
            label.textContent = 'โหมดคอม ✓';
        } else {
            btn.style.background = 'rgba(99, 102, 241, 0.15)';
            btn.style.borderColor = 'var(--border-subtle)';
            btn.style.color = 'var(--accent-primary)';
            btn.style.boxShadow = 'none';
            label.textContent = 'โหมดคอม';
        }
    }

    // ---- Frame fetching (Triple Buffered) ----
    async function rvFetchFrame() {
        if (!rvActive || rvActiveFetches >= RV_MAX_PARALLEL) return;
        
        rvActiveFetches++;
        const startTime = performance.now();
        const requestTime = Date.now();
        
        try {
            const res = await fetch(`${RV_API}?action=get_frame&device_id=${rvDeviceId}&agent_id=${rvAgentId}&_=${requestTime}`, { cache: 'no-store' });
            if (!res.ok) throw 'fail';
            
            const blob = await res.blob();
            const bitmap = await createImageBitmap(blob);
            
            if (requestTime > rvLastRenderedTime) {
                if (bitmap.width !== rvCanvas.width || bitmap.height !== rvCanvas.height) {
                    rvCanvas.width = bitmap.width; rvCanvas.height = bitmap.height;
                    rvRemoteW = bitmap.width; rvRemoteH = bitmap.height;
                    rvUpdateTransform();
                }
                rvCtx.drawImage(bitmap, 0, 0);
                rvLastRenderedTime = requestTime;
                rvFrameCount++; rvLastFrameTime = Date.now(); rvSetConnected(true);
            }
            bitmap.close();
            document.getElementById('rv-latency').textContent = Math.round(performance.now() - startTime) + 'ms';
        } catch (e) {
            if (Date.now() - rvLastFrameTime > 10000) rvSetConnected(false);
        } finally {
            rvActiveFetches--;
        }
    }

    function rvDoFrameLoop() {
        if (!rvActive) return;
        const now = Date.now();
        if (rvActiveFetches < RV_MAX_PARALLEL && (now - rvLastFetchTime > 1000 / RV_TARGET_FPS)) {
            rvLastFetchTime = now;
            rvFetchFrame();
        }
        rvFrameLoop = requestAnimationFrame(rvDoFrameLoop);
    }

    function rvSetConnected(c) {
        document.getElementById('rv-conn-dot').style.background = c ? '#28a745' : '#dc3545';
        document.getElementById('rv-conn-text').textContent = c ? 'Connected' : 'Disconnected';
    }

    // ---- Input sending ----
    function rvSendInput(event) {
        if (event.type === 'mousemove' && rvInputQueue.length > 0 && rvInputQueue[rvInputQueue.length-1].type === 'mousemove') {
            rvInputQueue[rvInputQueue.length-1] = event; return;
        }
        rvInputQueue.push(event);
        rvFlushInputs();
    }

    async function rvFlushInputs() {
        if (rvSendingInput || rvInputQueue.length === 0) return;
        rvSendingInput = true;
        const batch = rvInputQueue.splice(0, rvInputQueue.length);
        
        // Inject latches into events
        batch.forEach(ev => {
            if (ev.type === 'mousedown' || ev.type === 'keydown') {
                ev.shiftKey = rvLatches.Shift;
                ev.ctrlKey = rvLatches.Control;
                ev.altKey = rvLatches.Alt;
            }
        });

        try {
            await fetch(`${RV_API}?action=send_input&agent_id=${rvAgentId}&device_id=${rvDeviceId}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(batch.length === 1 ? batch[0] : { type: 'batch', events: batch })
            });
        } catch (e) {}
        rvSendingInput = false;
        if (rvInputQueue.length > 0) rvFlushInputs();
    }

    // ---- Coordinate helpers ----
    function rvGetCoords(clientX, clientY) {
        const rect = rvCanvas.getBoundingClientRect();
        return {
            x: Math.round((clientX - rect.left) * rvRemoteW / rect.width),
            y: Math.round((clientY - rect.top) * rvRemoteH / rect.height)
        };
    }

    // ---- Event handlers ----
    let rvLastMouseMove = 0;
    function rvOnMouseMove(e) {
        if (rvIsMobile || !rvActive) return;
        if (Date.now() - rvLastMouseMove < 30) return;
        rvLastMouseMove = Date.now();
        const p = rvGetCoords(e.clientX, e.clientY);
        rvSendInput({ type: 'mousemove', x: p.x, y: p.y });
    }
    function rvOnMouseDown(e) {
        if (rvIsMobile || !rvActive) return; e.preventDefault();
        const p = rvGetCoords(e.clientX, e.clientY);
        rvSendInput({ type: 'mousedown', x: p.x, y: p.y, button: {0:'left',1:'middle',2:'right'}[e.button]||'left' });
    }
    function rvOnMouseUp(e) {
        if (rvIsMobile || !rvActive) return; e.preventDefault();
        const p = rvGetCoords(e.clientX, e.clientY);
        rvSendInput({ type: 'mouseup', x: p.x, y: p.y, button: {0:'left',1:'middle',2:'right'}[e.button]||'left' });
    }
    function rvOnCtxMenu(e) { e.preventDefault(); }
    function rvOnWheel(e) {
        if (!rvActive) return; e.preventDefault();
        const p = rvGetCoords(e.clientX, e.clientY);
        rvSendInput({ type: 'scroll', x: p.x, y: p.y, deltaX: e.deltaX, deltaY: e.deltaY });
    }
    function rvOnDblClick(e) {
        if (rvIsMobile || !rvActive) return; e.preventDefault();
        const p = rvGetCoords(e.clientX, e.clientY);
        rvSendInput({ type: 'dblclick', x: p.x, y: p.y });
    }
    function rvOnKeyDown(e) {
        if (!rvActive) return;
        if (e.key === 'F11' || e.key === 'Escape') return;
        if (e.target.id === 'rv-kb-input') return;
        e.preventDefault();
        rvSendInput({ type: 'keydown', key: e.key, code: e.code, ctrlKey: e.ctrlKey, altKey: e.altKey, shiftKey: e.shiftKey, metaKey: e.metaKey });
    }
    function rvOnKeyUp(e) {
        if (!rvActive) return;
        if (e.key === 'F11') return;
        if (e.key === 'Escape') { closeRemoteViewer(); return; }
        if (e.target.id === 'rv-kb-input') return;
        e.preventDefault();
        rvSendInput({ type: 'keyup', key: e.key, code: e.code, ctrlKey: e.ctrlKey, altKey: e.altKey, shiftKey: e.shiftKey, metaKey: e.metaKey });
    }

    // ---- Touch handlers ----
    function rvHapticFeedback() {
        if ('vibrate' in navigator) navigator.vibrate(25);
    }

    function rvUpdateTouchCursor() {
        if (!rvIsMobile || !rvActive) return;
        const rect = rvCanvas.getBoundingClientRect();
        const sx = rvCursorX / rvRemoteW * rect.width + rect.left;
        const sy = rvCursorY / rvRemoteH * rect.height + rect.top;
        const tc = document.getElementById('rv-touch-cursor');
        // Tip of the arrow icon is at 3,3 in the 24x24 SVG
        tc.style.left = (sx - 3) + 'px';
        tc.style.top = (sy - 3) + 'px';
        
        rvAutoPan(rvCursorX, rvCursorY);
    }

    function rvOnTouchStart(e) {
        if (!rvActive) return; e.preventDefault();
        const touches = e.touches;
        if (touches.length === 2) {
            rvPinchStartDist = Math.hypot(touches[0].clientX - touches[1].clientX, touches[0].clientY - touches[1].clientY);
            rvPinchStartZoom = rvCanvasZoom;
            return;
        }
        if (touches.length !== 1) return;
        const t = touches[0];
        rvTouchState = { active: true, startX: t.clientX, startY: t.clientY, startCX: rvCursorX, startCY: rvCursorY, lastX: t.clientX, lastY: t.clientY, startTime: Date.now(), moved: false };
        // Pointer doesn't need border color change, use opacity or shadow if needed
        rvLongPressTimer = setTimeout(() => {
            if (!rvTouchState.moved) {
                rvHapticFeedback();
                rvSendInput({ type: 'mousedown', x: rvCursorX, y: rvCursorY, button: 'right' });
                rvSendInput({ type: 'mouseup', x: rvCursorX, y: rvCursorY, button: 'right' });
                rvShowMode('Right Click');
                rvTouchState.active = false;
            }
        }, 600);
    }

    function rvOnTouchMove(e) {
        if (!rvActive) return; e.preventDefault();
        const touches = e.touches;
        if (touches.length === 2) {
            const dist = Math.hypot(touches[0].clientX - touches[1].clientX, touches[0].clientY - touches[1].clientY);
            rvApplyZoom(Math.max(0.5, Math.min(3, rvPinchStartZoom * (dist / rvPinchStartDist))));
            return;
        }
        if (touches.length !== 1 || !rvTouchState.active) return;
        const t = touches[0];
        const dx = t.clientX - rvTouchState.lastX;
        const dy = t.clientY - rvTouchState.lastY;
        rvTouchState.lastX = t.clientX;
        rvTouchState.lastY = t.clientY;
        if (Math.abs(t.clientX - rvTouchState.startX) > 8 || Math.abs(t.clientY - rvTouchState.startY) > 8) {
            rvTouchState.moved = true;
            if (rvLongPressTimer) { clearTimeout(rvLongPressTimer); rvLongPressTimer = null; }
        }
        if (rvMobileMode === 'touch') {
            const rect = rvCanvas.getBoundingClientRect();
            rvCursorX = Math.max(0, Math.min(rvRemoteW, rvCursorX + dx * RV_SENSITIVITY * (rvRemoteW / rect.width)));
            rvCursorY = Math.max(0, Math.min(rvRemoteH, rvCursorY + dy * RV_SENSITIVITY * (rvRemoteH / rect.height)));
            rvSendInput({ type: 'mousemove', x: Math.round(rvCursorX), y: Math.round(rvCursorY) });
            rvUpdateTouchCursor();
        } else {
            const p = rvGetCoords(t.clientX, t.clientY);
            rvCursorX = p.x; rvCursorY = p.y;
            rvSendInput({ type: 'mousemove', x: p.x, y: p.y });
            rvUpdateTouchCursor();
        }
    }

    let rvLastTapTime = 0;
    function rvOnTouchEnd(e) {
        if (!rvActive) return; e.preventDefault();
        if (rvLongPressTimer) { clearTimeout(rvLongPressTimer); rvLongPressTimer = null; }
        if (!rvTouchState.active) return;
        rvTouchState.active = false;
        const elapsed = Date.now() - rvTouchState.startTime;
        if (!rvTouchState.moved && elapsed < 300) {
            if (rvMobileMode === 'drag') {
                const p = rvGetCoords(rvTouchState.startX, rvTouchState.startY);
                rvCursorX = p.x; rvCursorY = p.y;
            }
            rvHapticFeedback();
            rvSendInput({ type: 'mousedown', x: Math.round(rvCursorX), y: Math.round(rvCursorY), button: 'left' });
            setTimeout(() => rvSendInput({ type: 'mouseup', x: Math.round(rvCursorX), y: Math.round(rvCursorY), button: 'left' }), 30);
        }
        // Double tap
        const now = Date.now();
        if (now - rvLastTapTime < 300 && !rvTouchState.moved) {
            rvHapticFeedback();
            rvSendInput({ type: 'dblclick', x: Math.round(rvCursorX), y: Math.round(rvCursorY) });
        }
        rvLastTapTime = now;
    }

    // ---- Attach / Detach events ----
    let rvEventsAttached = false;
    function rvAttachEvents() {
        if (rvEventsAttached) return;
        rvEventsAttached = true;
        const c = document.getElementById('rv-canvas');
        c.addEventListener('mousemove', rvOnMouseMove);
        c.addEventListener('mousedown', rvOnMouseDown);
        c.addEventListener('mouseup', rvOnMouseUp);
        c.addEventListener('contextmenu', rvOnCtxMenu);
        c.addEventListener('wheel', rvOnWheel, { passive: false });
        c.addEventListener('dblclick', rvOnDblClick);
        c.addEventListener('touchstart', rvOnTouchStart, { passive: false });
        c.addEventListener('touchmove', rvOnTouchMove, { passive: false });
        c.addEventListener('touchend', rvOnTouchEnd, { passive: false });
        document.addEventListener('keydown', rvOnKeyDown);
        document.addEventListener('keyup', rvOnKeyUp);

        // Mobile keyboard input
        const kbi = document.getElementById('rv-kb-input');
        kbi.addEventListener('input', rvOnKbInput);
        kbi.addEventListener('keydown', rvOnKbKeydown);
    }
    function rvDetachEvents() {
        if (!rvEventsAttached) return;
        rvEventsAttached = false;
        const c = document.getElementById('rv-canvas');
        c.removeEventListener('mousemove', rvOnMouseMove);
        c.removeEventListener('mousedown', rvOnMouseDown);
        c.removeEventListener('mouseup', rvOnMouseUp);
        c.removeEventListener('contextmenu', rvOnCtxMenu);
        c.removeEventListener('wheel', rvOnWheel);
        c.removeEventListener('dblclick', rvOnDblClick);
        c.removeEventListener('touchstart', rvOnTouchStart);
        c.removeEventListener('touchmove', rvOnTouchMove);
        c.removeEventListener('touchend', rvOnTouchEnd);
        document.removeEventListener('keydown', rvOnKeyDown);
        document.removeEventListener('keyup', rvOnKeyUp);
        const kbi = document.getElementById('rv-kb-input');
        kbi.removeEventListener('input', rvOnKbInput);
        kbi.removeEventListener('keydown', rvOnKbKeydown);
    }

    function rvOnKbInput(e) {
        const data = e.data;
        if (data) {
            for (const ch of data) {
                rvSendInput({ type: 'keydown', key: ch, code: '' });
                rvSendInput({ type: 'keyup', key: ch, code: '' });
            }
        }
        document.getElementById('rv-kb-input').value = '';
    }
    function rvOnKbKeydown(e) {
        if (e.key === 'Backspace' || e.key === 'Enter' || e.key === 'Tab') {
            e.preventDefault();
            rvSendInput({ type: 'keydown', key: e.key, code: e.code });
            rvSendInput({ type: 'keyup', key: e.key, code: e.code });
        }
    }

    // ---- Mobile controls ----
    function rvSetMobileMode(mode) {
        rvMobileMode = mode;
        const touchBtn = document.getElementById('rv-m-touch');
        const dragBtn = document.getElementById('rv-m-drag');
        if (mode === 'touch') {
            touchBtn.className = 'rv-mbtn active';
            dragBtn.className = 'rv-mbtn';
        } else {
            dragBtn.className = 'rv-mbtn active';
            touchBtn.className = 'rv-mbtn';
        }
        touchBtn.style = ''; dragBtn.style = '';
        rvShowMode(mode === 'touch' ? '<i class="bi bi-hand-index-fill"></i> Trackpad Mode' : '<i class="bi bi-hand-index-thumb"></i> Direct Drag Mode');
    }
    function rvMobileRightClick() {
        rvSendInput({ type: 'mousedown', x: Math.round(rvCursorX), y: Math.round(rvCursorY), button: 'right' });
        setTimeout(() => rvSendInput({ type: 'mouseup', x: Math.round(rvCursorX), y: Math.round(rvCursorY), button: 'right' }), 50);
        rvShowMode('Right Click');
    }
    function rvMobileKeyboard() {
        document.getElementById('rv-kb-input').focus();
        rvShowMode('⌨️ Keyboard Open');
    }
    function rvZoomIn() { rvApplyZoom(Math.min(3, rvCanvasZoom + 0.25)); }
    function rvZoomOut() { rvApplyZoom(Math.max(0.5, rvCanvasZoom - 0.25)); }
    function rvZoomReset() { rvCanvasOffX = 0; rvCanvasOffY = 0; rvApplyZoom(1); }
    function rvSendCtrlAltDel() { rvSendInput({ type: 'keycombo', keys: ['Control', 'Alt', 'Delete'] }); }
    function rvApplyZoom(z) {
        rvCanvasZoom = z;
        rvUpdateTransform();
        rvShowMode(`Zoom: ${Math.round(z * 100)}%`);
    }

    function rvUpdateTransform() {
        const wrapper = document.getElementById('rv-canvas-wrap');
        const wr = wrapper.getBoundingClientRect();
        
        const maxOffX = 0;
        const minOffX = Math.min(0, wr.width - (rvCanvas.width * rvCanvasZoom));
        const maxOffY = 0;
        const minOffY = Math.min(0, wr.height - (rvCanvas.height * rvCanvasZoom));
        
        rvCanvasOffX = Math.max(minOffX, Math.min(maxOffX, rvCanvasOffX));
        rvCanvasOffY = Math.max(minOffY, Math.min(maxOffY, rvCanvasOffY));
        
        rvCanvas.style.transformOrigin = '0 0';
        rvCanvas.style.transform = `translate(${rvCanvasOffX}px, ${rvCanvasOffY}px) scale(${rvCanvasZoom})`;
    }

    function rvAutoPan(x, y) {
        if (rvCanvasZoom <= 1 || rvMobileMode === 'drag') return;
        const wrapper = document.getElementById('rv-canvas-wrap');
        const wr = wrapper.getBoundingClientRect();
        const rect = rvCanvas.getBoundingClientRect();
        const threshold = 50; 
        let moved = false;
        
        const relX = x / rvRemoteW * rect.width + rect.left;
        const relY = y / rvRemoteH * rect.height + rect.top;
        
        if (relX < wr.left + threshold) { rvCanvasOffX += 30; moved = true; }
        if (relX > wr.right - threshold) { rvCanvasOffX -= 30; moved = true; }
        if (relY < wr.top + threshold) { rvCanvasOffY += 30; moved = true; }
        if (relY > wr.bottom - threshold) { rvCanvasOffY -= 30; moved = true; }
        
        if (moved) rvUpdateTransform();
    }

    function rvSendQuickKey(key) {
        rvHapticFeedback();
        rvSendInput({ type: 'keydown', key: key, code: '' });
        setTimeout(() => rvSendInput({ type: 'keyup', key: key, code: '' }), 50);
    }

    function rvToggleLatch(key) {
        rvHapticFeedback();
        rvLatches[key] = !rvLatches[key];
        document.getElementById(`rv-l-${key.toLowerCase()}`).classList.toggle('active', rvLatches[key]);
        if (rvLatches[key]) {
            rvSendInput({ type: 'keydown', key: key, code: '' });
        } else {
            rvSendInput({ type: 'keyup', key: key, code: '' });
        }
    }
    function rvShowMode(text) {
        const el = document.getElementById('rv-mode-indicator');
        el.textContent = text;
        el.style.opacity = '1';
        setTimeout(() => el.style.opacity = '0', 1500);
    }

    // Initial load
    document.addEventListener('DOMContentLoaded', () => {
        loadMachines();
    });
</script>
<?php if (file_exists('footer.php')) include 'footer.php'; ?>
</body>
</html>
