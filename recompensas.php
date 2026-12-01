<?php
require_once 'bootstrap.php';

if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// Generar token CSRF para los botones de canje
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id_usuario = (int)$_SESSION['id_usuario'];

// ==========================================
// CATÁLOGO DE RECOMPENSAS DE SOCIOS
// ==========================================
$recompensas_socios = [
    1 => [
        'nombre' => 'Postre Gratis en Cenaduría Iscaret',
        'descripcion' => 'Canjea un postre tradicional en tu próxima cena al comprar cualquier platillo principal.',
        'costo_puntos' => 150,
        'tipo' => 'Gastronomía'
    ],
    2 => [
        'nombre' => '15% de Descuento en Cabañas Sierra Escondida',
        'descripcion' => 'Obtén un código de descuento válido para reservas de fin de semana en Calvillo.',
        'costo_puntos' => 300,
        'tipo' => 'Hospedaje'
    ],
    3 => [
        'nombre' => 'Tour 2x1 en Boca de Túnel',
        'descripcion' => 'Paga una entrada y tu acompañante entra gratis a los puentes colgantes.',
        'costo_puntos' => 500,
        'tipo' => 'Aventura'
    ]
];

// ==========================================
// LÓGICA PARA CANJEAR RECOMPENSAS (POST -> REDIRECT -> GET)
// ==========================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && post_str('accion') === 'canjear') {
    validar_csrf();

    $id_recompensa = filter_var($_POST['id_recompensa'] ?? null, FILTER_VALIDATE_INT);

    if ($id_recompensa !== false && isset($recompensas_socios[$id_recompensa])) {
        $costo = (int)$recompensas_socios[$id_recompensa]['costo_puntos'];

        // Descuento atómico: solo descuenta si el usuario tiene puntos suficientes
        $stmt_update = $conexion->prepare(
            "UPDATE usuarios
             SET puntos_exploracion = puntos_exploracion - ?
             WHERE id_usuario = ? AND puntos_exploracion >= ?"
        );
        $stmt_update->bind_param("iii", $costo, $id_usuario, $costo);
        $stmt_update->execute();

        if ($stmt_update->affected_rows === 1) {
            $codigo_cupon = "TREKKO-" . strtoupper(bin2hex(random_bytes(3)));
            $_SESSION['flash_recompensa'] = [
                'mensaje' => "¡Canje exitoso! Has obtenido: " . $recompensas_socios[$id_recompensa]['nombre'],
                'tipo_mensaje' => "exito",
                'cupon_generado' => $codigo_cupon
            ];
        } else {
            $_SESSION['flash_recompensa'] = [
                'mensaje' => "No tienes suficientes puntos para esta recompensa. ¡Sigue explorando!",
                'tipo_mensaje' => "error",
                'cupon_generado' => ''
            ];
        }
        $stmt_update->close();
    } else {
        $_SESSION['flash_recompensa'] = [
            'mensaje' => "Recompensa no válida.",
            'tipo_mensaje' => "error",
            'cupon_generado' => ''
        ];
    }

    header("Location: recompensas.php");
    exit();
}

// Recuperar y limpiar mensaje flash tras la redirección
$flash = $_SESSION['flash_recompensa'] ?? null;
unset($_SESSION['flash_recompensa']);

$mensaje = $flash['mensaje'] ?? '';
$tipo_mensaje = $flash['tipo_mensaje'] ?? '';
$cupon_generado = $flash['cupon_generado'] ?? '';

// ==========================================
// CONSULTAS ORIGINALES DEL USUARIO (Actualizadas)
// ==========================================
$stmt_puntos = $conexion->prepare("SELECT puntos_exploracion FROM usuarios WHERE id_usuario = ?");
$stmt_puntos->bind_param("i", $id_usuario);
$stmt_puntos->execute();
$puntos = (int)($stmt_puntos->get_result()->fetch_assoc()['puntos_exploracion'] ?? 0);
$stmt_puntos->close();

$stmt_viajes = $conexion->prepare("SELECT COUNT(id_itinerario) AS total_viajes FROM itinerarios WHERE id_usuario = ?");
$stmt_viajes->bind_param("i", $id_usuario);
$stmt_viajes->execute();
$total_viajes = (int)($stmt_viajes->get_result()->fetch_assoc()['total_viajes'] ?? 0);
$stmt_viajes->close();

$res_mun = $conexion->query("SELECT COUNT(id_municipio) AS total FROM municipios");
$total_municipios = ($res_mun && ($row_mun = $res_mun->fetch_assoc())) ? (int)$row_mun['total'] : 11;

$sql_lista_mun = "SELECT DISTINCT m.nombre 
                  FROM itinerarios i 
                  JOIN itinerario_detalle idet ON i.id_itinerario = idet.id_itinerario 
                  JOIN experiencias e ON idet.id_experiencia = e.id_experiencia 
                  JOIN municipios m ON e.id_municipio = m.id_municipio 
                  WHERE i.id_usuario = ?";
                  
$stmt_lista = $conexion->prepare($sql_lista_mun);
$stmt_lista->bind_param("i", $id_usuario);
$stmt_lista->execute();
$res_lista = $stmt_lista->get_result();

$municipios_visitados = [];
while ($fila = $res_lista->fetch_assoc()) {
    $municipios_visitados[] = $fila['nombre'];
}
$stmt_lista->close();

$municipios_descubiertos = count($municipios_visitados);
$porcentaje_progreso = ($total_municipios > 0) ? ($municipios_descubiertos / $total_municipios) * 100 : 0;

$lugar_mapa = ($municipios_descubiertos > 0) ? end($municipios_visitados) . ", Aguascalientes, Mexico" : "Estado de Aguascalientes, Mexico";
$url_mapa = "https://maps.google.com/maps?q=" . urlencode($lugar_mapa) . "&output=embed";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recompensas | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
    <style>
        .tarjeta-recompensa {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            border: 2px solid var(--color-gris-claro);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .costo-recompensa {
            background: #ffecb3;
            color: #d35400;
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 10px;
        }
        .cupon-box {
            background: #e9f7ef;
            border: 2px dashed #28a745;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-bottom: 20px;
        }
        .cupon-codigo {
            font-size: 1.8em;
            font-family: monospace;
            color: #155724;
            letter-spacing: 2px;
            font-weight: bold;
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
        
        <!-- ALERTAS Y CUPONES -->
        <?php if (!empty($mensaje)): ?>
            <div class="<?php echo ($tipo_mensaje === 'exito') ? 'mensaje-exito' : 'error-msg'; ?>" style="margin-bottom: 20px;">
                <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cupon_generado)): ?>
            <div class="cupon-box">
                <p>Muestra este código en el establecimiento asociado para hacer válido tu beneficio:</p>
                <div class="cupon-codigo"><?php echo htmlspecialchars($cupon_generado, ENT_QUOTES, 'UTF-8'); ?></div>
                <p style="font-size: 0.85em; color: #666; margin-top: 10px;">Captura esta pantalla. Válido por 30 días.</p>
            </div>
        <?php endif; ?>

        <div class="panel-blanco">
            <h2>Explora y gana</h2>
            
            <h3>Tu progreso</h3>
            <p class="puntos-destacados">🏆 <?php echo $puntos; ?> puntos acumulados</p>
            
            <p style="font-weight: bold; margin-bottom: 5px;">Municipios descubiertos: <?php echo $municipios_descubiertos; ?> de <?php echo $total_municipios; ?></p>
            
            <div class="progress-container">
                <div class="progress-bar" style="width: <?php echo $porcentaje_progreso; ?>%;"></div>
            </div>

            <?php if ($municipios_descubiertos > 0): ?>
                <p style="font-size: 0.9em; color: #666;">
                    <strong>Tus destinos:</strong> <?php echo htmlspecialchars(implode(", ", $municipios_visitados), ENT_QUOTES, 'UTF-8'); ?>
                </p>
            <?php endif; ?>

            <div class="contenedor-mapa">
                <iframe 
                    src="<?php echo htmlspecialchars($url_mapa, ENT_QUOTES, 'UTF-8'); ?>" 
                    width="100%" 
                    height="300" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy" 
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            <!-- SECCIÓN NUEVA: CANJE DE PUNTOS CON SOCIOS -->
            <h3 style="margin-top: 30px;">Beneficios de Socios Trekko</h3>
            <p class="texto-secundario" style="margin-bottom: 20px;">Usa tus puntos para desbloquear descuentos y recompensas en negocios locales.</p>
            
            <div class="categorias" style="margin-top: 20px;">
                <?php foreach ($recompensas_socios as $id => $recompensa): ?>
                    <div class="tarjeta-recompensa">
                        <div>
                            <span class="costo-recompensa">💎 <?php echo (int)$recompensa['costo_puntos']; ?> pts</span>
                            <h4 style="margin: 10px 0; color: var(--color-primario); font-size: 1.1em;"><?php echo htmlspecialchars($recompensa['nombre'], ENT_QUOTES, 'UTF-8'); ?></h4>
                            <p style="font-size: 0.9em; color: #555; line-height: 1.4;"><?php echo htmlspecialchars($recompensa['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        
                        <form action="recompensas.php" method="POST" style="margin-top: 15px;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="accion" value="canjear">
                            <input type="hidden" name="id_recompensa" value="<?php echo (int)$id; ?>">
                            
                            <?php if ($puntos >= $recompensa['costo_puntos']): ?>
                                <button type="submit" class="btn-submit" onclick="return confirm('¿Deseas gastar <?php echo (int)$recompensa['costo_puntos']; ?> puntos en esta recompensa?');">
                                    🎟️ Canjear
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn-submit" style="background-color: #ccc; cursor: not-allowed;" disabled>
                                    Faltan <?php echo (int)($recompensa['costo_puntos'] - $puntos); ?> pts
                                </button>
                            <?php endif; ?>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- SECCIÓN DE INSIGNIAS ORIGINAL -->
            <h3 style="margin-top: 30px;">Tus Insignias</h3>
            <ul class="lista-insignias">
                <?php if ($total_viajes >= 1): ?>
                    <li class="insignia-obtenida">✓ Planificador Novato (1+ itinerarios)</li>
                <?php else: ?>
                    <li class="insignia-pendiente">Planificador Novato (Guarda tu primer itinerario)</li>
                <?php endif; ?>

                <?php if ($total_viajes >= 5): ?>
                    <li class="insignia-obtenida">✓ Planificador Experto (5+ itinerarios)</li>
                <?php endif; ?>

                <?php if ($puntos >= 200): ?>
                    <li class="insignia-obtenida">✓ Viajero Frecuente (200+ puntos)</li>
                <?php endif; ?>

                <?php if ($municipios_descubiertos >= 3): ?>
                    <li class="insignia-obtenida">✓ Explorador Regional (3+ municipios distintos)</li>
                <?php endif; ?>
                
                <?php if ($municipios_descubiertos > 0 && $municipios_descubiertos == $total_municipios): ?>
                    <li class="insignia-obtenida" style="color: #d35400; font-weight: bold;">👑 Conquistador de Aguascalientes (Todos los municipios)</li>
                <?php endif; ?>
            </ul>
        </div>
    </main>

</body>
</html>