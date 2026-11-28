<?php
include 'conexion.php';

$es_produccion = (isset($config['ambiente']['entorno']) && $config['ambiente']['entorno'] === 'produccion');

if ($es_produccion) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => true,      
        'httponly' => true,    
        'samesite' => 'Strict' 
    ]);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>