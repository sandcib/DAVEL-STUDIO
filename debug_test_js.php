<?php
require_once __DIR__ . '/lib/security.php';
session_start();
$_SESSION['broker_user'] = 'cusmo01';
// Set session rented_device_ids to simulate what happens in load
$_SESSION['rented_device_ids'] = ['ESP8266_C82B96323179'];
$_SESSION['rented_ids_cache_time'] = time();

$payload = json_encode(['type' => 'mousemove', 'x' => 500, 'y' => 500]);
$url = 'http://localhost/api/local_api.php?action=send_input&agent_id=619a59c070cf&device_id=ESP8266_C82B96323179';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Cookie: PHPSESSID=' . session_id()]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$res = curl_exec($ch);
curl_close($ch);
echo "Result: $res\n";
?>
