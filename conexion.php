<?php
$ruta_config = __DIR__ . '/database/config.ini';

if (!file_exists($ruta_config)) {
    die("Error interno de configuración del servidor.");
}

$config = parse_ini_file($ruta_config, true);

$conexion = new mysqli(
    $config['base_de_datos']['host'],
    $config['base_de_datos']['usuario'],
    $config['base_de_datos']['password'],
    $config['base_de_datos']['bd'],
    isset($config['base_de_datos']['puerto']) ? (int)$config['base_de_datos']['puerto'] : 3306
);

if ($conexion->connect_error) {
    die("No fue posible conectar con el servicio de datos.");
}

$conexion->set_charset("utf8mb4");
?>