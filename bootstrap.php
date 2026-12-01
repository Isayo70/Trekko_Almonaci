<?php
require_once 'conexion.php';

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

// ==========================================================
// Funciones auxiliares de seguridad y validación de entradas
// ==========================================================

// Devuelve texto limpio desde POST (si mandan un arreglo o falta el campo, devuelve '')
function post_str(string $key): string {
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? trim($_POST[$key]) : '';
}

// Devuelve texto sin recortar espacios (ideal para contraseñas)
function post_raw_str(string $key): string {
    return (isset($_POST[$key]) && is_string($_POST[$key])) ? $_POST[$key] : '';
}

// Devuelve texto limpio desde GET
function get_str(string $key): string {
    return (isset($_GET[$key]) && is_string($_GET[$key])) ? trim($_GET[$key]) : '';
}

// Valida el token CSRF asegurando que sea string antes de hash_equals()
function validar_csrf(): void {
    $token = post_str('csrf_token');
    if (empty($_SESSION['csrf_token']) || $token === '' || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        die("Acción denegada: Token de seguridad inválido.");
    }
}
?>