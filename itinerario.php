<?php
require_once 'bootstrap.php';
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$id_usuario = (int)$_SESSION['id_usuario'];
$mensaje = '';
$tipo_mensaje = 'exito';

if (!isset($_SESSION['itinerario_temporal']) || !is_array($_SESSION['itinerario_temporal'])) {
    $_SESSION['itinerario_temporal'] = [];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validar_csrf();

    $accion = post_str('accion');

    if ($accion === 'eliminar') {
        $indice = filter_var($_POST['indice'] ?? null, FILTER_VALIDATE_INT);
        if ($indice !== false && $indice !== null && isset($_SESSION['itinerario_temporal'][$indice])) {
            array_splice($_SESSION['itinerario_temporal'], $indice, 1);
            $mensaje = "Actividad eliminada del itinerario.";
            $tipo_mensaje = 'exito';
        }
    }

    if ($accion === 'cancelar') {
        $_SESSION['itinerario_temporal'] = [];
        $mensaje = "El armado del viaje ha sido cancelado.";
        $tipo_mensaje = 'exito';
    }

    if ($accion === 'cancelar_guardado') {
        $id_itinerario_cancelar = filter_var($_POST['id_itinerario'] ?? null, FILTER_VALIDATE_INT);

        if ($id_itinerario_cancelar !== false && $id_itinerario_cancelar > 0) {
            $stmt_check = $conexion->prepare("SELECT id_itinerario FROM itinerarios WHERE id_itinerario = ? AND id_usuario = ?");
            $stmt_check->bind_param("ii", $id_itinerario_cancelar, $id_usuario);
            $stmt_check->execute();
            $res_check = $stmt_check->get_result();

            if ($res_check->num_rows > 0) {
                $conexion->begin_transaction();
                try {
                    // 1. Borrar primero las actividades asociadas (para no romper llaves foráneas)
                    $stmt_del_detalle = $conexion->prepare("DELETE FROM itinerario_detalle WHERE id_itinerario = ?");
                    $stmt_del_detalle->bind_param("i", $id_itinerario_cancelar);
                    $stmt_del_detalle->execute();
                    $stmt_del_detalle->close();

                    // 2. Borrar el itinerario principal
                    $stmt_del_itinerario = $conexion->prepare("DELETE FROM itinerarios WHERE id_itinerario = ?");
                    $stmt_del_itinerario->bind_param("i", $id_itinerario_cancelar);
                    $stmt_del_itinerario->execute();
                    $stmt_del_itinerario->close();

                    $conexion->commit();
                    $mensaje = "Reserva cancelada con éxito. No se te ha cobrado nada.";
                    $tipo_mensaje = 'exito';
                } catch (Exception $e) {
                    $conexion->rollback();
                    $mensaje = "Ocurrió un error al intentar cancelar. Inténtalo más tarde.";
                    $tipo_mensaje = 'error';
                }
            } else {
                $mensaje = "Acción no autorizada.";
                $tipo_mensaje = 'error';
            }
            $stmt_check->close();
        }
    }

    // ==========================================
    // GUARDAR EL ITINERARIO EN LA BASE DE DATOS
    // ==========================================
    if ($accion === 'guardar') {
        if (count($_SESSION['itinerario_temporal']) > 0) {
            $presupuesto_total = 0.0;
            $tiempo_total = 0.0;
            foreach ($_SESSION['itinerario_temporal'] as $item) {
                $presupuesto_total += (float)($item['precio'] ?? 0);
                $tiempo_total += (float)($item['duracion_horas'] ?? 0);
            }

            $nombre_ingresado = mb_substr(post_str('nombre_itinerario'), 0, 100, 'UTF-8');
            $nombre_itinerario = ($nombre_ingresado !== '') ? $nombre_ingresado : ("Mi Viaje - " . date("d/m/Y"));

            $conexion->begin_transaction();

            try {
                $stmt_itinerario = $conexion->prepare("INSERT INTO itinerarios (id_usuario, nombre_itinerario, presupuesto_total, tiempo_total_horas) VALUES (?, ?, ?, ?)");
                if (!$stmt_itinerario) {
                    throw new Exception("Error en preparación de itinerario: " . $conexion->error);
                }
                $stmt_itinerario->bind_param("isdd", $id_usuario, $nombre_itinerario, $presupuesto_total, $tiempo_total);
                if (!$stmt_itinerario->execute()) {
                    throw new Exception("Error al ejecutar guardado de itinerario: " . $stmt_itinerario->error);
                }

                $id_itinerario_nuevo = $conexion->insert_id;
                $stmt_itinerario->close();

                $stmt_detalle = $conexion->prepare("INSERT INTO itinerario_detalle (id_itinerario, id_experiencia) VALUES (?, ?)");
                if (!$stmt_detalle) {
                    throw new Exception("Error en preparación de detalle: " . $conexion->error);
                }
                foreach ($_SESSION['itinerario_temporal'] as $item) {
                    $id_exp_item = (int)($item['id_experiencia'] ?? 0);
                    $stmt_detalle->bind_param("ii", $id_itinerario_nuevo, $id_exp_item);
                    if (!$stmt_detalle->execute()) {
                        throw new Exception("Error al insertar detalle de actividad: " . $stmt_detalle->error);
                    }
                }
                $stmt_detalle->close();

                $puntos_ganados = 50 + (count($_SESSION['itinerario_temporal']) * 10);
                $stmt_puntos = $conexion->prepare("UPDATE usuarios SET puntos_exploracion = puntos_exploracion + ? WHERE id_usuario = ?");
                if (!$stmt_puntos) {
                    throw new Exception("Error en preparación de puntos: " . $conexion->error);
                }
                $stmt_puntos->bind_param("ii", $puntos_ganados, $id_usuario);
                if (!$stmt_puntos->execute()) {
                    throw new Exception("Error al actualizar puntos: " . $stmt_puntos->error);
                }
                $stmt_puntos->close();

                $conexion->commit();

                $_SESSION['itinerario_temporal'] = [];
                $mensaje = "¡Itinerario '{$nombre_itinerario}' guardado con éxito! Has ganado {$puntos_ganados} puntos.";
                $tipo_mensaje = 'exito';

            } catch (Exception $e) {
                $conexion->rollback();
                $mensaje = "No fue posible guardar el itinerario. Inténtalo nuevamente.";
                $tipo_mensaje = 'error';
            }
        } else {
            $mensaje = "No puedes guardar un viaje vacío. ¡Explora el catálogo y agrega algunas experiencias primero!";
            $tipo_mensaje = 'error';
        }
    }
}

$presupuesto_estimado = 0.0;
$tiempo_estimado = 0.0;
foreach ($_SESSION['itinerario_temporal'] as $actividad) {
    $presupuesto_estimado += (float)($actividad['precio'] ?? 0);
    $tiempo_estimado += (float)($actividad['duracion_horas'] ?? 0);
}

$sql_historial = "SELECT i.id_itinerario, i.nombre_itinerario, i.presupuesto_total, i.tiempo_total_horas, i.fecha_creacion,
                         GROUP_CONCAT(e.nombre SEPARATOR ' • ') AS actividades
                  FROM itinerarios i
                  LEFT JOIN itinerario_detalle idet ON i.id_itinerario = idet.id_itinerario
                  LEFT JOIN experiencias e ON idet.id_experiencia = e.id_experiencia
                  WHERE i.id_usuario = ?
                  GROUP BY i.id_itinerario
                  ORDER BY i.fecha_creacion DESC";

$stmt_historial = $conexion->prepare($sql_historial);
$stmt_historial->bind_param("i", $id_usuario);
$stmt_historial->execute();
$historial_guardado = $stmt_historial->get_result();
$stmt_historial->close();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Itinerario | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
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
        <section class="panel-blanco">
            <h2>Mi itinerario en construcción</h2>
            
            <?php if (!empty($mensaje)): ?>
                <div class="<?php echo ($tipo_mensaje === 'error') ? 'error-msg' : 'mensaje-exito'; ?>" style="margin-bottom: 20px;">
                    <?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <p class="resumen-presupuesto">
                Presupuesto estimado actual: $<?php echo number_format($presupuesto_estimado, 2); ?>
            </p>
            
            <div class="lista-itinerario">
                <?php if (count($_SESSION['itinerario_temporal']) > 0): ?>
                    <?php foreach ($_SESSION['itinerario_temporal'] as $indice => $actividad): ?>
                        <div class="item-itinerario item-itinerario-flex">
                            <div class="detalle-texto-item">
                                <strong><?php echo htmlspecialchars((string)($actividad['nombre'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong> 
                                <span>(<?php echo htmlspecialchars((string)($actividad['duracion_horas'] ?? 0), ENT_QUOTES, 'UTF-8'); ?> h)</span>
                                <span class="precio-item margen-izquierdo">$<?php echo number_format((float)($actividad['precio'] ?? 0), 2); ?></span>
                            </div>
                            <form action="itinerario.php" method="POST" class="form-en-linea">
                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="indice" value="<?php echo (int)$indice; ?>">
                                <button type="submit" class="btn-eliminar" title="Quitar actividad" onclick="return confirm('¿Estás seguro de que deseas quitar esta experiencia de tu viaje?');">🗑️ Quitar</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="texto-centrado texto-secundario">
                        Aún no has agregado actividades a tu itinerario. ¡Ve a <a href="explorar.php" class="enlace-resaltado">Explorar</a>!
                    </p>
                <?php endif; ?>
            </div>

            <div class="pie-itinerario">
                <p class="tiempo-total">Tiempo estimado total: <?php echo htmlspecialchars((string)$tiempo_estimado, ENT_QUOTES, 'UTF-8'); ?> h</p>
                
                <div class="contenedor-formulario-viaje">
                    <form action="itinerario.php" method="POST" style="flex: 1;">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                        <input type="hidden" name="accion" value="guardar">
                        
                        <label for="nombre_itinerario" class="label-bloque">Nombre de tu viaje:</label>
                        <input type="text" id="nombre_itinerario" name="nombre_itinerario" maxlength="100" class="input-bloque" placeholder="Ej. Fin de semana en Calvillo" <?php echo (count($_SESSION['itinerario_temporal']) === 0) ? 'disabled' : ''; ?> required>

                        <!-- Botones agrupados del carrito superior -->
                        <div style="display: flex; gap: 15px; margin-top: 15px;">
                            <button type="submit" class="btn-submit" style="flex: 2;" <?php echo (count($_SESSION['itinerario_temporal']) === 0) ? 'disabled' : ''; ?>>
                                ✅ Guardar Itinerario
                            </button>
                    </form>

                    <form action="itinerario.php" method="POST" style="flex: 1;">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                            <input type="hidden" name="accion" value="cancelar">
                            
                            <button type="submit" class="btn-eliminar" style="width: 100%; height: 100%; padding: 12px; font-size: 1em;" onclick="return confirm('¿Estás seguro de vaciar el carrito actual?');" <?php echo (count($_SESSION['itinerario_temporal']) === 0) ? 'disabled' : ''; ?>>
                                Vaciar Carrito
                            </button>
                    </form>
                        </div>
                </div>
            </div>
        </section>

        <section class="panel-blanco margen-superior">
            <h2>Mis viajes guardados</h2>

            <?php if ($historial_guardado && $historial_guardado->num_rows > 0): ?>
                <div class="historial-contenedor">
                    <?php while($viaje = $historial_guardado->fetch_assoc()): ?>
                        <article class="tarjeta-historial">
                            <div class="cabecera-historial">
                                <h3 class="titulo-historial"><?php echo htmlspecialchars((string)($viaje['nombre_itinerario'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                                <time class="fecha-historial"><?php echo date("d/m/Y H:i", strtotime((string)$viaje['fecha_creacion'])); ?></time>
                            </div>
                            
                            <p class="cuerpo-historial">
                                <strong>Actividades:</strong> <?php echo htmlspecialchars((string)($viaje['actividades'] ?? 'Sin actividades asociadas'), ENT_QUOTES, 'UTF-8'); ?>
                            </p>

                            <div class="pie-historial">
                                <span>Duración total: <?php echo htmlspecialchars((string)($viaje['tiempo_total_horas'] ?? 0), ENT_QUOTES, 'UTF-8'); ?> h</span>
                                <span class="costo-historial">Costo total: $<?php echo number_format((float)($viaje['presupuesto_total'] ?? 0), 2); ?></span>
                            </div>

                            <!-- AQUÍ ESTÁN LOS NUEVOS BOTONES LADO A LADO -->
                            <div style="margin-top: 15px; display: flex; justify-content: flex-end; gap: 10px;">
                                
                                <!-- Botón para Cancelar Reserva -->
                                <form action="itinerario.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="accion" value="cancelar_guardado">
                                    <input type="hidden" name="id_itinerario" value="<?php echo (int)$viaje['id_itinerario']; ?>">
                                    <button type="submit" style="background-color: #dc3545; color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;" onclick="return confirm('¿Estás seguro de que deseas cancelar estas vacaciones? Esta acción borrará el viaje de tu historial y no se te cobrará nada.');">
                                        ❌ Cancelar Viaje
                                    </button>
                                </form>

                                <!-- Botón de Pagar -->
                                <form action="confirmar_pago.php" method="POST">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="id_reserva" value="<?php echo (int)$viaje['id_itinerario']; ?>">
                                    <input type="hidden" name="metodo_pago" value="Tarjeta">
                                    <button type="submit" style="background-color: #28a745; color: white; border: none; padding: 8px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 14px;">
                                        ✅ Pagar $<?php echo number_format((float)($viaje['presupuesto_total'] ?? 0), 2); ?>
                                    </button>
                                </form>
                                
                            </div>

                        </article>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="texto-centrado texto-secundario margen-superior-pequeno">No tienes ningún viaje guardado en tu historial todavía.</p>
            <?php endif; ?>
        </section>
    </main>

</body>
</html>