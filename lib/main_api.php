<?php
// broker/lib/main_api.php - Communicates with the Main System API
require_once __DIR__ . '/file_helper.php';

class MainSystemAPI {
    private $apiUrl;
    private $configFile;
    private $config;
    private $debugFile;

    public function __construct() {
        $this->configFile = __DIR__ . '/../data/config.json';
        $this->config = load_json($this->configFile) ?: [];
        
        // Use configured URL, default to remote if not set
        $this->apiUrl = $this->config['main_system_url'] ?? 'https://cusmo84.online/api/rental_bridge_api.php';
        $this->debugFile = __DIR__ . '/../data/api_debug.log';
    }

    private function log($msg) {
        $timestamp = date('Y-m-d H:i:s');
        @file_put_contents($this->debugFile, "[$timestamp] $msg\n", FILE_APPEND);
    }

    private function request($action, $data = [], $useAuth = true) {
        $url = $this->apiUrl;
        $data['action'] = $action;
        $this->log(">> Request: $action | URL: $url");

        if ($useAuth) {
            $token = $this->getAuthToken();
            if (!$token) {
                // Try to login automatically
                if (!$this->autoLogin()) {
                    return ['status' => 'error', 'message' => 'Broker system not authenticated. Please check admin panel.'];
                }
                $token = $this->config['auth_token'];
            }
            $data['auth_token'] = $token;
        }

        // Always send shop_id for context
        $data['shop_id'] = $this->config['main_shop_id'] ?? '';

        $ch = curl_init();
        // Add Bridge API Key header if configured
        $bridgeKey = $this->config['main_api_key'] ?? '';
        if (!empty($bridgeKey)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-Bridge-API-Key: $bridgeKey"
            ]);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 8); // Reduce from 15 to 8 for faster failure
        // If testing locally on HTTPS with self-signed certs:
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        $start = microtime(true);
        $response = curl_exec($ch);
        $duration = round(microtime(true) - $start, 3);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            $this->log("Req: $action | Err: $curlError | Dur: {$duration}s | URL: $url");
        } else if ($httpCode !== 200) {
            $this->log("Req: $action | HTTP: $httpCode | Dur: {$duration}s | URL: $url");
        }

        if (!$response) {
            $this->log("<< Response: $action | FAILED (No Response) | Dur: {$duration}s");
            return ['status' => 'error', 'message' => 'API Connection Failed'];
        }

        $decoded = json_decode($response, true);
        $this->log("<< Response: $action | HTTP: $httpCode | Dur: {$duration}s | JSON: " . ($decoded ? 'OK' : 'FAIL'));
        
        // Handle token expiration
        if ($httpCode === 401 && $useAuth) {
            if ($this->autoLogin()) {
                // Retry requested action once
                $data['auth_token'] = $this->config['auth_token'];
                
                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                $retry_response = curl_exec($ch);
                curl_close($ch);
                if ($retry_response) {
                    return json_decode($retry_response, true) ?: ['status' => 'error', 'message' => 'Invalid JSON on retry'];
                }
            }
        }

        return $decoded ?: ['status' => 'error', 'message' => 'Invalid JSON from Main System. URL: ' . $url . ' | Snippet: ' . substr(strip_tags($response), 0, 100)];
    }

    private function autoLogin() {
        if (empty($this->config['main_username']) || empty($this->config['main_password']) || empty($this->config['main_shop_id'])) {
            return false;
        }

        // Circuit breaker: don't retry too often if failed recently
        $lastFail = $this->config['last_login_fail'] ?? 0;
        if (time() - $lastFail < 30) {
            return false;
        }

        $res = $this->request('login', [
            'username' => $this->config['main_username'],
            'password' => $this->config['main_password']
        ], false);

        if (($res['status'] ?? '') === 'success' && !empty($res['auth_token'])) {
            $this->config['auth_token'] = $res['auth_token'];
            unset($this->config['last_login_fail']);
            save_json($this->configFile, $this->config);
            return true;
        } else {
            $this->config['last_login_fail'] = time();
            save_json($this->configFile, $this->config);
        }
        return false;
    }

    private function getAuthToken() {
        return $this->config['auth_token'] ?? null;
    }

    // --- API Exposed Methods ---

    public function checkSession() {
        return $this->request('check_session');
    }

    public function getShopInfo() {
        return $this->request('get_shop_info', [], false);
    }

    public function getMachines() {
        return $this->request('get_machines', [], false);
    }

    public function getMyRentals() {
        return $this->request('my_rentals');
    }

    public function rentMachine($device_id, $duration_type, $duration_value, $payment_method = 'points') {
        return $this->request('rent', [
            'device_id' => $device_id,
            'duration_type' => $duration_type,
            'duration_value' => $duration_value,
            'payment_method' => $payment_method
        ]);
    }

    public function extendRental($device_id, $duration_type, $duration_value, $payment_method = 'points') {
        return $this->request('extend_rental', [
            'device_id' => $device_id,
            'duration_type' => $duration_type,
            'duration_value' => $duration_value,
            'payment_method' => $payment_method
        ]);
    }

    public function pauseRental($device_id) {
        return $this->request('pause_rental', [
            'device_id' => $device_id
        ]);
    }

    public function controlState($device_id, $state) {
        return $this->request('send_command', [
            'device_id' => $device_id,
            'command' => $state
        ]);
    }

    public function setTimer($device_id, $target_time, $command = 'SHUTDOWN', $command_text = 'ปิดเครื่อง', $timer_owner = '') {
        return $this->request('set_timer', [
            'device_id' => $device_id,
            'target_time' => $target_time,
            'command' => $command,
            'command_text' => $command_text,
            'timer_owner' => $timer_owner
        ]);
    }

    public function cancelTimer($device_id) {
        return $this->request('cancel_timer', [
            'device_id' => $device_id
        ]);
    }

    public function getFrame($agent_id, $retry = true) {
        if (empty($this->config['auth_token'])) {
            $this->log("!! getFrame: Missing auth_token. Attempting autoLogin.");
            if (!$this->autoLogin()) return false;
        }

        $url = $this->apiUrl;
        $postData = [
            'action' => 'get_frame',
            'auth_token' => $this->config['auth_token'],
            'agent_id' => $agent_id
        ];
        
        $this->log(">> getFrame Start | Agent: $agent_id | URL: $url");
        
        $ch = curl_init();
        // Add Bridge API Key header if configured
        $bridgeKey = $this->config['main_api_key'] ?? '';
        if (!empty($bridgeKey)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "X-Bridge-API-Key: $bridgeKey"
            ]);
        }
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $start = microtime(true);
        $response = curl_exec($ch);
        $duration = round(microtime(true) - $start, 3);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err = curl_error($ch);
        curl_close($ch);
        
        if ($curl_err || $http_code !== 200) {
            $this->log("<< getFrame FAILED | HTTP: $http_code | Err: $curl_err | Dur: {$duration}s");
        } else {
            $len = strlen($response);
            $snippet = substr(trim($response), 0, 30);
            $this->log("<< getFrame SUCCESS | Len: $len | Snippet: $snippet | Dur: {$duration}s");
        }
        
        if ($http_code === 200 && !empty($response)) {
            return $response;
        } elseif ($http_code === 401 && $retry) {
            $this->log("!! getFrame Unauthorized (401). Retrying autoLogin once.");
            if ($this->autoLogin()) {
                return $this->getFrame($agent_id, false);
            }
        }
        return false;
    }

    private function fastRequest($action, $data = []) {
        $url = $this->apiUrl;
        $data['action'] = $action;
        $data['auth_token'] = $this->getAuthToken();
        $data['shop_id'] = $this->config['main_shop_id'] ?? '';
        
        $postData = http_build_query($data);
        $this->log(">> FastRequest: $action (Fire & Forget)");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 3000); // Increased timeout to prevent dropping input
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        // Use multi-handle trick for "non-blocking" feel or just short timeout
        curl_exec($ch); 
        curl_close($ch);
        return ['status' => 'success', 'message' => 'Sent (Fast)'];
    }

    public function sendInput($agent_id, $input_data) {
        return $this->fastRequest('send_input', [
            'agent_id' => $agent_id,
            'input_data' => is_string($input_data) ? $input_data : json_encode($input_data)
        ]);
    }
}
?>
