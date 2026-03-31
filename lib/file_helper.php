<?php
// broker/lib/file_helper.php - Flat-file Database Helper for Broker System
function load_json($path) {
    if (!file_exists($path)) return null;
    $content = @file_get_contents($path);
    if (!$content) return null;
    return json_decode($content, true);
}

function save_json($path, $data) {
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) return false;
    $dir = dirname($path);
    if (!file_exists($dir)) @mkdir($dir, 0777, true);
    
    $tmp = $path . '.' . uniqid() . '.tmp';
    if (file_put_contents($tmp, $json) === false) return false;
    
    if (file_exists($path)) {
        @copy($path, $path . '.bak');
    }
    
    if (@rename($tmp, $path)) return true;
    @unlink($tmp);
    return false;
}

function processWithLock($path, callable $callback) {
    $lockFile = $path . '.lock';
    $dir = dirname($path);
    if (!file_exists($dir)) @mkdir($dir, 0777, true);
    
    $fp = fopen($lockFile, 'c');
    if (!$fp) return false;
    
    $result = false;
    if (flock($fp, LOCK_EX)) {
        $data = load_json($path);
        // If data is null because file is missing, we initialize as empty array
        // but let the callback handle it.
        $res = $callback($data);
        if ($res !== false && $res !== null) {
            save_json($path, $data);
            $result = true;
        } else if ($res === false) {
             // callback explicitly failed
             $result = false;
        }
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return $result;
}
?>
