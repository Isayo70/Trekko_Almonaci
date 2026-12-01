<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

$id_usuario = (int)$_SESSION['id_usuario'];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validar_csrf();
}

$id_raw = $_POST['id_itinerario'] ?? $_POST['id_reserva'] ?? $_GET['id_itinerario'] ?? $_GET['id_reserva'] ?? null;
$id_itinerario = filter_var($id_raw, FILTER_VALIDATE_INT);

if ($id_itinerario === false || $id_itinerario <= 0) {
    header("Location: itinerario.php");
    exit();
}

$stmt = $conexion->prepare(
    "SELECT nombre_itinerario, presupuesto_total
     FROM itinerarios
     WHERE id_itinerario = ? AND id_usuario = ?"
);
$stmt->bind_param("ii", $id_itinerario, $id_usuario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows !== 1) {
    $stmt->close();
    header("Location: itinerario.php");
    exit();
}

$viaje = $resultado->fetch_assoc();
$stmt->close();

$nombre_viaje = $viaje['nombre_itinerario'] ?? 'Itinerario';
$monto_real = max(0.0, (float)($viaje['presupuesto_total'] ?? 0));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Confirmado | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
    <style>
        .pantalla-exito {
            max-width: 600px;
            margin: 60px auto;
            text-align: center;
            padding: 50px 30px;
        }
        .icono-check {
            width: 90px;
            height: 90px;
            fill: #28a745;
            margin-bottom: 20px;
        }
        .texto-destacado {
            color: #28a745;
            font-size: 32px;
            margin-bottom: 15px;
        }
        .detalle-pago {
            font-size: 18px;
            color: #444;
            margin-bottom: 10px;
        }
        .btn-regresar {
            display: inline-block;
            background-color: #004d40; 
            color: white;
            padding: 12px 30px;
            text-decoration: none;
            border-radius: 6px;
            font-weight: bold;
            margin-top: 25px;
            transition: background-color 0.3s;
        }
        .btn-regresar:hover {
            background-color: #00332a;
        }
    </style>
</head>
<body>

    <header>
        <div class="logo">
            <h1><a href="index.php" class="logo-link">Trekko</a></h1>
        </div>
        <nav>
            <a href="explorar.php">Explorar</a>
            <a href="itinerario.php">Mi Itinerario</a>
            <a href="recompensas.php">Recompensas</a>
            <a href="logout.php">Salir (<?php echo htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)</a>
        </nav>
    </header>

    <main>
        <section class="panel-blanco pantalla-exito">
            <svg xmlns="http://www.w3.org/2000/svg" class="icono-check" viewBox="0 0 16 16">
                <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>
            </svg>
            
            <h2 class="texto-destacado">¡Pago Exitoso!</h2>
            
            <p class="detalle-pago">
                Se ha procesado correctamente tu pago por <strong>$<?php echo number_format($monto_real, 2); ?> MXN</strong> para <strong><?php echo htmlspecialchars($nombre_viaje, ENT_QUOTES, 'UTF-8'); ?></strong>.
            </p>
            <p style="color: #666;">
                Tu viaje está confirmado. ¡Prepárate para disfrutar tu experiencia turística!
            </p>
            
            <a href="itinerario.php" class="btn-regresar">Volver a mis viajes</a>
        </section>
    </main>

</body>
</html>