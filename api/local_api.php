<?php
// broker/api/local_api.php - Handles Auth, Renting, Topup for Broker's Customers
require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../lib/file_helper.php';
require_once __DIR__ . '/../lib/main_api.php';

init_broker_session();
header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$inputData = [];
$rawInput = file_get_contents('php://input');
if ($rawInput) {
    $json = json_decode($rawInput, true);
    if ($json) {
        if (empty($action) && isset($json['action'])) $action = $json['action'];
        $inputData = $json;
    }
}
$usersFile = __DIR__ . '/../data/users.json';
$historyFile = __DIR__ . '/../data/history.json';

// --- AUTHENTICATION ---
if ($action === 'register') {
    $username = trim(strtolower($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    if (strlen($username) < 3 || strlen($password) < 6 || !preg_match('/^[a-z0-9_]+$/', $username)) {
        echo json_encode(['status' => 'error', 'message' => 'Username/Password ไม่ถูกต้อง หรือสั้นเกินไป']);
        exit;
    }

    $created = false;
    processWithLock($usersFile, function(&$users) use ($username, $password, &$created) {
        $users = $users ?: [];
        if (isset($users[$username])) {
            return false;
        }
        $users[$username] = [
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_BCRYPT),
            'points' => 0.00,
            'stored_time' => 0,
            'stored_zones' => [],
            'created_at' => date('Y-m-d H:i:s')
        ];
        $created = true;
        return true;
    });

    if ($created) {
        echo json_encode(['status' => 'success', 'message' => 'สมัครสมาชิกสำเร็จ']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Username นี้มีอยู่ในระบบแล้ว']);
    }
    exit;
}

if ($action === 'login') {
    $username = trim(strtolower($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';
    
    $users = load_json($usersFile) ?: [];
    if (isset($users[$username]) && password_verify($password, $users[$username]['password_hash'])) {
        $_SESSION['broker_user'] = $username;
        echo json_encode(['status' => 'success', 'message' => 'เข้าสู่ระบบสำเร็จ']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Username หรือ Password ไม่ถูกต้อง']);
    }
    exit;
}

if ($action === 'logout') {
    unset($_SESSION['broker_user']);
    echo json_encode(['status' => 'success', 'message' => 'ออกจากระบบสำเร็จ']);
    exit;
}

// --- REQUIRE LOCAL AUTH FOR BELOW ---
if (!is_broker_user()) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthenticated']);
    exit;
}
$username = $_SESSION['broker_user'];

// --- GET MACHINES (Proxy + Markup) ---
if ($action === 'get_machines') {
    // 1. Get info from main API with Broker-level caching (3 seconds)
    $cacheFile = __DIR__ . '/../data/machines_cache.json';
    $cacheTime = 3; // seconds
    $res = null;

    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < $cacheTime)) {
        $res = json_decode(file_get_contents($cacheFile), true);
    }
    
    if (!$res || ($res['status'] ?? '') !== 'success') {
        $api = new MainSystemAPI();
        $res = $api->getMachines();
        if (($res['status'] ?? '') === 'success') {
            file_put_contents($cacheFile, json_encode($res));
        }
    }
    
    if (($res['status'] ?? '') !== 'success') {
        echo json_encode(['status' => 'error', 'message' => 'ไม่สามารถดึงข้อมูลเครื่องได้: ' . ($res['message'] ?? 'Unknown Error')]);
        exit;
    }

    // 2. Apply Broker Markup Prices
    $config = load_json(__DIR__ . '/../data/config.json') ?: [];
    $muHour = floatval($config['markup_hourly'] ?? 0);
    $muDay = floatval($config['markup_daily'] ?? 0);
    $muMonth = floatval($config['markup_monthly'] ?? 0);

    foreach ($res['machines'] as &$m) {
        // Only markup if the base price > 0 (to avoid making offline/repairing machines cost money)
        if ($m['pricing']['hourly'] > 0) $m['pricing']['hourly'] += $muHour;
        if ($m['pricing']['daily'] > 0) $m['pricing']['daily'] += $muDay;
        if ($m['pricing']['monthly'] > 0) $m['pricing']['monthly'] += $muMonth;

        if ($m['base_pricing']['hourly'] > 0) $m['base_pricing']['hourly'] += $muHour;
        if ($m['base_pricing']['daily'] > 0) $m['base_pricing']['daily'] += $muDay;
        if ($m['base_pricing']['monthly'] > 0) $m['base_pricing']['monthly'] += $muMonth;
        
        // Hide actual rented_by username for privacy since it's proxying
        if ($m['status'] === 'rented') {
            // Broker uses 1 master account. If it's rented by the broker master account, check if it's rented by the LOCAL user.
            $masterUser = $config['main_username'] ?? '';
            if (($m['rented_by'] ?? '') === $masterUser) {
                // Actually, we must cross-reference this with the local active rentals! Wait!
                // For simplicity, just hide who rented it. We will verify specific ownership in 'my_rentals'.
                $m['rented_by'] = 'Someone';
            }
        }
    }

    echo json_encode($res);
    exit;
}

// --- LOG TRANSACTION HELPER ---
function addHistory($type, $tenant, $amount, $status, $note, $ref = '') {
    global $historyFile;
    processWithLock($historyFile, function(&$history) use ($type, $tenant, $amount, $status, $note, $ref) {
        $history = $history ?: [];
        $history[] = [
            'id' => uniqid(),
            'type' => $type,
            'tenant' => $tenant,
            'amount' => floatval($amount),
            'status' => $status,
            'note' => $note,
            'ref' => $ref,
            'created_at' => date('Y-m-d H:i:s')
        ];
        return true;
    });
}
// --- TRUEMONEY ANGPAO TOPUP ---
if ($action === 'topup') {
    $config = load_json(__DIR__ . '/../data/config.json') ?: [];
    $phone = $config['truemoney_phone'] ?? '';
    $tmMin = floatval($config['truemoney_min'] ?? 10);
    $tmFee = floatval($config['truemoney_fee'] ?? 0);
    $gift_link = trim($_POST['gift'] ?? '');
    
    if (empty($phone)) {
        echo json_encode(['status' => 'error', 'message' => 'ร้านยังไม่ได้ตั้งเบอร์รับเงิน กรุณาแจ้งผู้ดูแล']);
        exit;
    }
    
    if (empty($gift_link) || !preg_match('/^https:\/\/gift\.truemoney\.com\/campaign\/\?v=[a-zA-Z0-9]+$/', $gift_link)) {
        echo json_encode(['status' => 'error', 'message' => 'ลิงก์ซองของขวัญไม่ถูกต้อง']);
        exit;
    }

    $historyFile = __DIR__ . '/../data/topup_history.json';
    $history = load_json($historyFile) ?: [];

    foreach ($history as $record) {
        if (($record['gift_link'] ?? '') === $gift_link && ($record['status'] ?? '') === 'success') {
            echo json_encode(['status' => 'error', 'message' => 'ลิงก์นี้ถูกใช้งานไปแล้ว']);
            exit;
        }
    }

    // Call Primary TrueMoney API
    $primary_api_url = 'https://api.mystrix2.me/truemoney';
    $ch = curl_init($primary_api_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(['phone' => $phone, 'gift' => $gift_link]));
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Fallback logic
    if ($response === false || $http_code !== 200) {
        $voucher_code = str_replace('https://gift.truemoney.com/campaign/?v=', '', $gift_link);
        $fallback_api_url = 'https://apiparkxd.pro/api/topup';
        $ch2 = curl_init($fallback_api_url);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, http_build_query(['phone' => $phone, 'voucher' => $voucher_code]));
        curl_setopt($ch2, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($ch2);
        $http_code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);
    }

    if ($http_code !== 200) {
        $error_response = json_decode($response, true);
        $message = 'API Connection Error (HTTP: ' . $http_code . ')';
        if (isset($error_response['status']['message'])) $message = $error_response['status']['message'];
        
        processWithLock($historyFile, function(&$hist) use ($username, $phone, $gift_link, $message) {
            $hist = $hist ?: [];
            $hist[] = ['id' => uniqid(), 'username' => $username, 'phone' => $phone, 'gift_link' => $gift_link, 'amount' => 0, 'status' => 'failed', 'note' => $message, 'created_at' => date('Y-m-d H:i:s')];
            return true;
        });
        echo json_encode(['status' => 'error', 'message' => $message]);
        exit;
    }

    $result = json_decode($response, true);
    $isFallbackFormat = isset($result['status']) && is_string($result['status']);
    
    $amount = 0;
    $apiMsg = 'Unknown error';
    $status_str = '';
    
    if ($isFallbackFormat) {
        if ($result['status'] === 'success') {
            $amount = floatval($result['amount'] ?? 0);
            $status_str = 'SUCCESS';
        } else {
            $apiMsg = $result['message'] ?? 'Unknown fallback error';
        }
    } else {
        $apiCode = $result['status']['code'] ?? $result['redeemResponse']['status']['code'] ?? '';
        $apiMsg = $result['status']['message'] ?? $result['redeemResponse']['status']['message'] ?? 'Unknown error';
        if (strtoupper($apiCode) === 'SUCCESS' || $apiCode === '') {
            $amount = floatval($result['data']['voucher']['redeemed_amount_baht'] ?? $result['data']['voucher']['amount_baht'] ?? 0);
            $status_str = 'SUCCESS';
        }
    }

    if ($status_str === 'SUCCESS') {
        if ($amount < $tmMin) {
            $msg = 'ขั้นต่ำในการเติมเงินคือ ' . $tmMin . ' บาท (ยอดในซอง: ' . $amount . ')';
            processWithLock($historyFile, function(&$hist) use ($username, $phone, $gift_link, $msg) {
                $hist = $hist ?: [];
                $hist[] = ['id' => uniqid(), 'username' => $username, 'phone' => $phone, 'gift_link' => $gift_link, 'amount' => 0, 'status' => 'failed', 'note' => $msg, 'created_at' => date('Y-m-d H:i:s')];
                return true;
            });
            echo json_encode(['status' => 'error', 'message' => $msg]);
            exit;
        }

        if ($amount > 0) {
            $pointsToReceive = $amount - ($amount * ($tmFee / 100));
            
            $newPoints = 0;
            processWithLock($usersFile, function(&$users) use ($username, $pointsToReceive, &$newPoints) {
                if (!isset($users[$username]['points'])) $users[$username]['points'] = 0;
                $users[$username]['points'] += $pointsToReceive;
                $newPoints = $users[$username]['points'];
                return true;
            });
            
            processWithLock($historyFile, function(&$hist) use ($username, $phone, $gift_link, $amount, $tmFee, $pointsToReceive) {
                $hist = $hist ?: [];
                $hist[] = ['id' => uniqid(), 'username' => $username, 'phone' => $phone, 'gift_link' => $gift_link, 'amount' => $amount, 'status' => 'success', 'note' => "Redeemed (Fee: {$tmFee}%, Received: {$pointsToReceive})", 'created_at' => date('Y-m-d H:i:s')];
                return true;
            });
            
            echo json_encode(['status' => 'success', 'message' => "เติมเงินสำเร็จ {$amount} บาท เลท {$tmFee}%", 'amount' => $amount, 'received_points' => $pointsToReceive, 'new_points' => $newPoints]);
            exit;
        }
    }
    
    processWithLock($historyFile, function(&$hist) use ($username, $phone, $gift_link, $apiMsg) {
        $hist = $hist ?: [];
        $hist[] = ['id' => uniqid(), 'username' => $username, 'phone' => $phone, 'gift_link' => $gift_link, 'amount' => 0, 'status' => 'failed', 'note' => $apiMsg, 'created_at' => date('Y-m-d H:i:s')];
        return true;
    });
    echo json_encode(['status' => 'error', 'message' => $apiMsg]);
    exit;
}

// --- RENT MACHINE ---
if ($action === 'rent') {
    $device_id = $_POST['device_id'] ?? '';
    $duration_type = $_POST['duration_type'] ?? '';
    $duration_value = intval($_POST['duration_value'] ?? 0);
    $payment_method = $_POST['payment_method'] ?? 'points';
    
    if (empty($device_id) || empty($duration_type) || $duration_value <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
        exit;
    }

    $config = load_json(__DIR__ . '/../data/config.json') ?: [];
    $muHour = floatval($config['markup_hourly'] ?? 0);
    $muDay = floatval($config['markup_daily'] ?? 0);
    $muMonth = floatval($config['markup_monthly'] ?? 0);

    // 1. Fetch machines from main API to calculate BASE price
    $api = new MainSystemAPI();
    $res = $api->getMachines();
    $targetMachine = null;
    
    if (($res['status'] ?? '') === 'success' && !empty($res['machines'])) {
        foreach ($res['machines'] as $m) {
            if ($m['device_id'] === $device_id) { $targetMachine = $m; break; }
        }
    }
    
    if (!$targetMachine) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบเครื่องหรือเครื่องไม่พร้อมใช้งาน']);
        exit;
    }

    // 2. Calculate Local Marked-up Price
    $basePrice = 0;
    $markup = 0;
    $seconds = 0;
    
    // We only markup if base price > 0
    if ($duration_type === 'hour') {
        $basePrice = $targetMachine['pricing']['hourly'] * $duration_value;
        if ($targetMachine['pricing']['hourly'] > 0) $markup = $muHour * $duration_value;
        $seconds = $duration_value * 3600;
    } elseif ($duration_type === 'day') {
        $basePrice = $targetMachine['pricing']['daily'] * $duration_value;
        if ($targetMachine['pricing']['daily'] > 0) $markup = $muDay * $duration_value;
        $seconds = $duration_value * 86400;
    } elseif ($duration_type === 'month') {
        $basePrice = $targetMachine['pricing']['monthly'] * $duration_value;
        if ($targetMachine['pricing']['monthly'] > 0) $markup = $muMonth * $duration_value;
        $seconds = $duration_value * 30 * 86400;
    }
    
    $localPrice = $basePrice + $markup;

    // 3. Verify Local Balance
    $deducted = false;
    $local_remaining = 0;
    if ($payment_method === 'stored_time') {
        // ... (Stored time logic)
        echo json_encode(['status' => 'error', 'message' => 'Stored time is coming soon']);
        exit;
    } else {
        $resLocal = processWithLock($usersFile, function(&$users) use ($username, $localPrice, &$local_remaining) {
            $current = floatval($users[$username]['points'] ?? 0);
            if ($current < $localPrice) return false;
            $users[$username]['points'] = $current - $localPrice;
            $local_remaining = $users[$username]['points'];
            return true;
        });
        
        if (!$resLocal) {
            echo json_encode(['status' => 'error', 'message' => 'พ้อยท์ไม่พอ (ต้องการ: ' . $localPrice . ')']);
            exit;
        }
        $deducted = true;
    }

    // 4. Rent on Main System via Proxy
    $rentRes = $api->rentMachine($device_id, $duration_type, $duration_value, $payment_method);
    
    if (($rentRes['status'] ?? '') === 'success') {
        // Success on Main System! Create local rental record
        processWithLock($usersFile, function(&$users) use ($username, $device_id, $targetMachine, $seconds, $duration_type, $duration_value, $localPrice, &$local_remaining) {
            if (!isset($users[$username]['rentals'])) $users[$username]['rentals'] = [];
            $now = time();
            $users[$username]['rentals'][] = [
                'id' => 'lrent_' . uniqid(),
                'device_id' => $device_id,
                'device_name' => $targetMachine['name'],
                'start_time' => date('Y-m-d H:i:s', $now),
                'end_time' => date('Y-m-d H:i:s', $now + $seconds),
                'duration_type' => $duration_type,
                'duration_value' => $duration_value,
                'price_paid' => $localPrice
            ];
            $local_remaining = $users[$username]['points'];
            return true;
        });
        
        addHistory('rent', $username, $localPrice, 'success', "เช่าเครื่อง {$targetMachine['name']} ($duration_value $duration_type)", $device_id);
        
        // Clear rental cache to ensure new rental is picked up
        unset($_SESSION['rented_device_ids']);
        
        echo json_encode([
            'status' => 'success', 
            'message' => 'เช่าเครื่องลุล่วง!', 
            'remaining_points' => number_format($local_remaining, 2)
        ]);
    } else {
        // Failed on Main System -> Refund local points!
        if ($deducted && $payment_method !== 'stored_time') {
            processWithLock($usersFile, function(&$users) use ($username, $localPrice) {
                $users[$username]['points'] += $localPrice;
                return true;
            });
        }
        $msg = $rentRes['message'] ?? 'Main system API failed';
        echo json_encode(['status' => 'error', 'message' => 'เช่าฝั่งเซิร์ฟเวอร์หลักล้มเหลว: ' . $msg]);
    }
    exit;
}

// --- MY RENTALS ---
if ($action === 'my_rentals') {
    $api = new MainSystemAPI();
    $res = $api->getMyRentals();
    
    // Filter to ONLY show machines rented by THIS local user
    $localUserRentals = [];
    $users = load_json($usersFile) ?: [];
    $myLocalRentals = $users[$username]['rentals'] ?? [];
    
    // Create map of local rented device IDs
    $myDeviceIds = array_column($myLocalRentals, 'device_id');
    
    // Update session cache for faster remote actions
    $_SESSION['rented_device_ids'] = $myDeviceIds;
    $_SESSION['rented_ids_cache_time'] = time();
    
    if (($res['status'] ?? '') === 'success' && !empty($res['rentals'])) {
        foreach ($res['rentals'] as $r) {
            if (in_array($r['device_id'], $myDeviceIds)) {
                $localUserRentals[] = $r;
            }
        }
    }
    
    $res['rentals'] = $localUserRentals;
    $res['points'] = number_format($users[$username]['points'] ?? 0, 2);
    echo json_encode($res);
    exit;
}

// --- EXTEND RENTAL ---
if ($action === 'extend_rental') {
    // Similar to rent, proxy it.
    echo json_encode(['status' => 'error', 'message' => 'Extend coming soon in Broker updates.']);
    exit;
}

// --- CONTROL MACHINE ---
if ($action === 'control') {
    $device_id = $_POST['device_id'] ?? '';
    $state = $_POST['state'] ?? '';
    
    // Optimized ownership check via session cache
    $myDeviceIds = $_SESSION['rented_device_ids'] ?? [];
    $cacheTime = $_SESSION['rented_ids_cache_time'] ?? 0;
    
    if (empty($myDeviceIds) || (time() - $cacheTime > 15)) {
        $users = load_json($usersFile) ?: [];
        $myLocalRentals = $users[$username]['rentals'] ?? [];
        $myDeviceIds = array_column($myLocalRentals, 'device_id');
        $_SESSION['rented_device_ids'] = $myDeviceIds;
        $_SESSION['rented_ids_cache_time'] = time();
    }
    
    $isOwner = in_array($device_id, $myDeviceIds);
    
    if (!$isOwner) {
        echo json_encode(['status' => 'error', 'message' => 'คุณไม่ได้เช่าเครื่องนี้อยู่']);
        exit;
    }
    
    $api = new MainSystemAPI();
    $res = $api->controlState($device_id, $state);
    echo json_encode($res);
    exit;
}

// --- TIMER CONTROL ---
if ($action === 'set_timer') {
    $device_id = $_POST['device_id'] ?? '';
    $target_time = $_POST['target_time'] ?? 0;
    $command = $_POST['command'] ?? 'SHUTDOWN';
    $command_text = $_POST['command_text'] ?? 'ปิดเครื่อง';
    
    $myDeviceIds = $_SESSION['rented_device_ids'] ?? [];
    $cacheTime = $_SESSION['rented_ids_cache_time'] ?? 0;
    if (empty($myDeviceIds) || (time() - $cacheTime > 15)) {
        $users = load_json($usersFile) ?: [];
        $myLocalRentals = $users[$username]['rentals'] ?? [];
        $myDeviceIds = array_column($myLocalRentals, 'device_id');
        $_SESSION['rented_device_ids'] = $myDeviceIds;
        $_SESSION['rented_ids_cache_time'] = time();
    }
    
    if (!in_array($device_id, $myDeviceIds)) {
        echo json_encode(['status' => 'error', 'message' => 'คุณไม่ได้เช่าเครื่องนี้อยู่']);
        exit;
    }
    
    $api = new MainSystemAPI();
    $res = $api->setTimer($device_id, $target_time, $command, $command_text, $username);
    echo json_encode($res);
    exit;
}

if ($action === 'cancel_timer') {
    $device_id = $_POST['device_id'] ?? '';
    
    $myDeviceIds = $_SESSION['rented_device_ids'] ?? [];
    $cacheTime = $_SESSION['rented_ids_cache_time'] ?? 0;
    if (empty($myDeviceIds) || (time() - $cacheTime > 15)) {
        $users = load_json($usersFile) ?: [];
        $myLocalRentals = $users[$username]['rentals'] ?? [];
        $myDeviceIds = array_column($myLocalRentals, 'device_id');
        $_SESSION['rented_device_ids'] = $myDeviceIds;
        $_SESSION['rented_ids_cache_time'] = time();
    }
    
    if (!in_array($device_id, $myDeviceIds)) {
        echo json_encode(['status' => 'error', 'message' => 'คุณไม่ได้เช่าเครื่องนี้อยู่']);
        exit;
    }
    
    $api = new MainSystemAPI();
    $res = $api->cancelTimer($device_id);
    echo json_encode($res);
    exit;
}

// --- Remote Viewer: Get Frame ---
if ($action === 'get_frame' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $device_id = $_GET['device_id'] ?? '';
    $agent_id = $_GET['agent_id'] ?? '';
    
    $api = new MainSystemAPI();
    $timestamp = date('Y-m-d H:i:s');
    @file_put_contents(__DIR__ . '/../data/api_debug.log', "[$timestamp] Local Get Frame Start: Agent $agent_id\n", FILE_APPEND);
    
    if (empty($device_id) || empty($agent_id)) {
        echo "Missing parameters";
        exit;
    }
    
    // Optimized ownership check via session cache
    $myDeviceIds = $_SESSION['rented_device_ids'] ?? [];
    $cacheTime = $_SESSION['rented_ids_cache_time'] ?? 0;
    
    if (empty($myDeviceIds) || (time() - $cacheTime > 15)) {
        $users = load_json($usersFile) ?: [];
        $myLocalRentals = $users[$username]['rentals'] ?? [];
        $myDeviceIds = array_column($myLocalRentals, 'device_id');
        $_SESSION['rented_device_ids'] = $myDeviceIds;
        $_SESSION['rented_ids_cache_time'] = time();
    }
    
    $isOwner = in_array($device_id, $myDeviceIds);
    
    if (!$isOwner) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthenticated for this device']);
        exit;
    }
    
    $api = new MainSystemAPI();
    
    // Check if we have a token before trying
    $config = load_json(__DIR__ . '/../data/config.json') ?: [];
    if (empty($config['auth_token'])) {
        header("HTTP/1.1 401 Unauthorized");
        echo "Missing Auth Token in Broker Config";
        exit;
    }

    $frameData = $api->getFrame($agent_id);
    
    if ($frameData !== false) {
        header('Content-Type: image/jpeg');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        echo $frameData;
    } else {
        header("HTTP/1.1 502 Bad Gateway");
        echo "Failed to fetch frame from main system API";
    }
    exit;
}

// --- Remote Viewer: Send Input ---
if ($action === 'send_input' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $device_id = $_POST['device_id'] ?? $_GET['device_id'] ?? $inputData['device_id'] ?? '';
    $agent_id = $_POST['agent_id'] ?? $_GET['agent_id'] ?? $inputData['agent_id'] ?? '';
    $input_payload = $_POST['input_data'] ?? $inputData ?? '';
    
    if (empty($agent_id) || empty($input_payload)) {
        echo json_encode(['status' => 'error', 'message' => 'Missing data']);
        exit;
    }
    
    // If it was raw JSON, remove 'action' and 'agent_id' from the payload to send only the event(s)
    if (is_array($input_payload)) {
        unset($input_payload['action'], $input_payload['agent_id'], $input_payload['device_id']);
    }
    
    @file_put_contents(__DIR__ . '/../data/api_debug.log', "[" . date('Y-m-d H:i:s') . "] send_input | device: $device_id | agent: $agent_id | payload size: " . strlen(json_encode($input_payload)) . "\n", FILE_APPEND);
    
    // Optimized ownership check via session cache
    $myDeviceIds = $_SESSION['rented_device_ids'] ?? [];
    $cacheTime = $_SESSION['rented_ids_cache_time'] ?? 0;
    
    if (empty($myDeviceIds) || (time() - $cacheTime > 15)) {
        $users = load_json($usersFile) ?: [];
        $myLocalRentals = $users[$username]['rentals'] ?? [];
        $myDeviceIds = array_column($myLocalRentals, 'device_id');
        $_SESSION['rented_device_ids'] = $myDeviceIds;
        $_SESSION['rented_ids_cache_time'] = time();
    }
    
    $isOwner = in_array($device_id, $myDeviceIds);
    
    if (!$isOwner) {
        echo json_encode(['status' => 'error', 'message' => 'Unauthenticated for this device']);
        exit;
    }
    
    $api = new MainSystemAPI();
    $res = $api->sendInput($agent_id, $input_payload);
    echo json_encode($res);
    exit;
}

// --- GET HISTORY ---
if ($action === 'get_history') {
    $hist_file = __DIR__ . '/../data/history.json';
    $topup_file = __DIR__ . '/../data/topup_history.json';
    
    $history = load_json($hist_file) ?: [];
    $topups = load_json($topup_file) ?: [];
    
    $my_history = [];
    foreach ($history as $h) {
        if (($h['tenant'] ?? '') === $username) {
            $my_history[] = $h;
        }
    }
    
    $my_topups = [];
    foreach ($topups as $t) {
        if (($t['username'] ?? '') === $username) {
            $my_topups[] = $t;
        }
    }
    
    // Sort descending by created_at
    usort($my_history, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') <=> strtotime($a['created_at'] ?? '0');
    });
    usort($my_topups, function($a, $b) {
        return strtotime($b['created_at'] ?? '0') <=> strtotime($a['created_at'] ?? '0');
    });
    
    echo json_encode([
        'status' => 'success',
        'history' => $my_history,
        'topups' => $my_topups
    ]);
    exit;
}
?>
