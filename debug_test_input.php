<?php
require_once __DIR__ . '/lib/main_api.php';
$api = new MainSystemAPI();
$res = $api->sendInput('619a59c070cf', ['type' => 'mousedown', 'x' => 100, 'y' => 100, 'button' => 'left']);
print_r($res);
?>
