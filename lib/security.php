<?php
// broker/lib/security.php - Session and Security for Broker System
function init_broker_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400,
            'path' => dirname($_SERVER['SCRIPT_NAME']) . '/',
            'secure' => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        session_start();
    }
}

function is_broker_admin() {
    return isset($_SESSION['broker_admin']) && $_SESSION['broker_admin'] === true;
}

function require_broker_admin() {
    init_broker_session();
    if (!is_broker_admin()) {
        header('Location: admin_login.php');
        exit;
    }
}

function is_broker_user() {
    return isset($_SESSION['broker_user']);
}

function require_broker_user() {
    init_broker_session();
    if (!is_broker_user()) {
        header('Location: index.php');
        exit;
    }
    return $_SESSION['broker_user'];
}
?>
