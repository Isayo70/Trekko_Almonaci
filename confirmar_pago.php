<?php
session_start();
include 'bootstrap.php'; 

$monto = $_POST['monto'] ?? 0;
$id_itinerario = $_POST['id_reserva'] ?? 0;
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
                Se ha procesado correctamente tu pago por <strong>$<?php echo number_format($monto, 2); ?> MXN</strong>.
            </p>
            <p style="color: #666;">
                Tu viaje está confirmado. ¡Prepárate para disfrutar tu experiencia turística!
            </p>
            
            <a href="itinerario.php" class="btn-regresar">Volver a mis viajes</a>
        </section>
    </main>

</body>
</html>