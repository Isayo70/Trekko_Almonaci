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

if (!isset($_SESSION['itinerario_temporal']) || !is_array($_SESSION['itinerario_temporal'])) {
    $_SESSION['itinerario_temporal'] = [];
}

if (!isset($_SESSION['resenas_usuarios']) || !is_array($_SESSION['resenas_usuarios'])) {
    $_SESSION['resenas_usuarios'] = [];
}

$mensaje_agregado = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validar_csrf();

    $accion = post_str('accion');

    if ($accion === 'agregar') {
        $id_experiencia = filter_var($_POST['id_experiencia'] ?? null, FILTER_VALIDATE_INT);

        if ($id_experiencia !== false && $id_experiencia > 0) {
            $stmt_check = $conexion->prepare("SELECT nombre, precio, duracion_horas FROM experiencias WHERE id_experiencia = ?");
            $stmt_check->bind_param("i", $id_experiencia);
            $stmt_check->execute();
            $resultado_check = $stmt_check->get_result();

            if ($resultado_check->num_rows > 0) {
                $datos_reales = $resultado_check->fetch_assoc();

                $ya_existe = false;
                foreach ($_SESSION['itinerario_temporal'] as $item) {
                    if ((int)($item['id_experiencia'] ?? 0) === $id_experiencia) {
                        $ya_existe = true;
                        break;
                    }
                }

                if ($ya_existe) {
                    $mensaje_agregado = "⚠️ Esta actividad ya está en tu itinerario.";
                } else {
                    $_SESSION['itinerario_temporal'][] = [
                        'id_experiencia' => $id_experiencia,
                        'nombre'         => (string)$datos_reales['nombre'],
                        'precio'         => (float)$datos_reales['precio'],
                        'duracion_horas' => (float)$datos_reales['duracion_horas']
                    ];
                    $mensaje_agregado = "✅ ¡Actividad agregada con éxito!";
                }
            }
            $stmt_check->close();
        }
    }

    if ($accion === 'calificar') {
        $id_exp_cal = filter_var($_POST['id_experiencia'] ?? null, FILTER_VALIDATE_INT);
        $estrellas  = filter_var($_POST['estrellas'] ?? null, FILTER_VALIDATE_INT);
        $comentario = post_str('comentario');

        if ($id_exp_cal !== false && $id_exp_cal > 0 && $estrellas !== false && $estrellas >= 1 && $estrellas <= 5 && $comentario !== '') {
            if (mb_strlen($comentario, 'UTF-8') > 300) {
                $comentario = mb_substr($comentario, 0, 300, 'UTF-8');
            }

            if (!isset($_SESSION['resenas_usuarios'][$id_exp_cal]) || !is_array($_SESSION['resenas_usuarios'][$id_exp_cal])) {
                $_SESSION['resenas_usuarios'][$id_exp_cal] = [];
            }

            if (count($_SESSION['resenas_usuarios'][$id_exp_cal]) >= 20) {
                array_shift($_SESSION['resenas_usuarios'][$id_exp_cal]);
            }

            $_SESSION['resenas_usuarios'][$id_exp_cal][] = [
                'usuario'    => $_SESSION['nombre'] ?? 'Viajero Trekko',
                'estrellas'  => (int)$estrellas,
                'comentario' => $comentario,
                'fecha'      => date('d/m/Y')
            ];
            $mensaje_agregado = "⭐ ¡Gracias! Tu calificación y crítica se han publicado sin costo.";
        }
    }
}

// ==========================================
// MOTOR DE BÚSQUEDA Y LISTADO (GET)
// ==========================================
$busqueda = get_str('busqueda');
$sql = "SELECT e.id_experiencia, e.nombre, e.descripcion, e.imagen, e.categoria, e.precio, e.duracion_horas, m.nombre AS nombre_municipio 
        FROM experiencias e 
        LEFT JOIN municipios m ON e.id_municipio = m.id_municipio";

if ($busqueda !== '') {
    $busqueda_segura = "%" . $busqueda . "%";

    $sql .= " WHERE e.nombre LIKE ? OR e.categoria LIKE ? OR m.nombre LIKE ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("sss", $busqueda_segura, $busqueda_segura, $busqueda_segura);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $stmt->close();
} else {
    $resultado = $conexion->query($sql);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Explorar | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
    <style>
        /* Estilos en armonía con el Diseño Cálido / Terracota */
        :root {
            --color-marfil: #F9F6F0;
            --color-terracota: #C85A32;
            --color-terracota-hover: #A74723;
            --color-dorado: #D4AF37;
        }

        body {
            background-color: var(--color-marfil);
        }

        .panel-blanco {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid rgba(212, 175, 55, 0.25);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.05);
            padding: 2rem;
        }

        .panel-blanco h2 {
            color: var(--color-terracota);
            margin-top: 0;
        }

        /* Chips de filtros rápidos para mayor extensión */
        .filtros-rapidos {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 15px;
        }

        .chip-filtro {
            background: #fffaf5;
            color: var(--color-terracota);
            border: 1px solid var(--color-dorado);
            padding: 6px 14px;
            border-radius: 20px;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: bold;
            transition: all 0.2s ease;
        }

        .chip-filtro:hover {
            background: var(--color-terracota);
            color: white;
        }

        .tarjeta-experiencia {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid rgba(212, 175, 55, 0.3);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .tarjeta-experiencia:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 30px rgba(200, 90, 50, 0.15);
        }

        .cabecera-experiencia {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
        }

        .titulo-experiencia {
            color: var(--color-terracota);
            margin: 0;
        }

        .badge-estrellas {
            background: #fffdf5;
            color: #b8860b;
            border: 1px solid var(--color-dorado);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: bold;
            white-space: nowrap;
        }

        .precio-experiencia {
            font-size: 1.35rem;
            font-weight: bold;
            color: #27ae60;
        }

        .btn-agregar {
            background-color: var(--color-terracota);
            color: white;
            border: 1px solid var(--color-dorado);
            border-radius: 25px;
            padding: 10px 22px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-agregar:hover {
            background-color: var(--color-terracota-hover);
            transform: scale(1.03);
            box-shadow: 0 4px 12px rgba(200, 90, 50, 0.3);
        }

        .input-busqueda {
            border-radius: 25px;
            padding: 12px 20px;
            border: 1px solid var(--color-dorado);
        }

        .btn-ancho-auto {
            background-color: var(--color-terracota);
            border-radius: 25px;
            padding: 12px 25px;
        }

        .btn-ancho-auto:hover {
            background-color: var(--color-terracota-hover);
        }

        .fila-meta-maps {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            background-color: #fffaf5;
            border: 1px solid rgba(212, 175, 55, 0.2);
            padding: 8px 12px;
            border-radius: 8px;
        }

        .meta-experiencia {
            background: none;
            border: none;
            padding: 0;
            margin: 0;
        }

        .btn-google-maps {
            background-color: #4285F4;
            color: white;
            text-decoration: none;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: background-color 0.2s;
        }

        .btn-google-maps:hover {
            background-color: #3367d6;
        }

        /* Estilos de Críticas y Reseñas sin suscripción */
        details.caja-criticas {
            margin-top: 12px;
            border-top: 1px dashed rgba(212, 175, 55, 0.4);
            padding-top: 10px;
            font-size: 0.9rem;
        }

        details.caja-criticas summary {
            cursor: pointer;
            color: var(--color-terracota);
            font-weight: bold;
            outline: none;
        }

        .comentario-item {
            background: #fdfbf7;
            border-left: 3px solid var(--color-dorado);
            padding: 8px 12px;
            border-radius: 6px;
            margin-top: 8px;
        }

        .form-critica {
            margin-top: 10px;
            display: flex;
            flex-direction: column;
            gap: 8px;
            background: #fffaf5;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid rgba(212, 175, 55, 0.3);
        }

        .traductor-box {
            display: inline-block;
            background: rgba(255, 255, 255, 0.15);
            padding: 2px 8px;
            border-radius: 6px;
        }

        .footer-identidad {
            text-align: center;
            padding: 1.5rem;
            color: #666;
            font-size: 0.85rem;
            border-top: 1px solid rgba(212, 175, 55, 0.3);
            margin-top: 2rem;
        }
    </style>
</head>
<body>

    <header>
        <div class="logo">
            <h1><a href="index.php" class="logo-link">🚂 Trekko</a></h1>
        </div>
        <nav style="align-items: center;">
            <a href="explorar.php">Explorar</a>
            <a href="itinerario.php">Mi Itinerario</a>
            <a href="recompensas.php">Recompensas</a>
            <a href="logout.php">Salir (<?php echo htmlspecialchars($_SESSION['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)</a>
            <!-- RECOMENDACIÓN: Traductor / Cambio de idioma -->
            <div id="google_translate_element" class="traductor-box" title="Cambiar idioma"></div>
        </nav>
    </header>

    <main>
        <section class="panel-blanco margen-inferior">
            <h2>Encuentra una experiencia</h2>
            <form action="explorar.php" method="GET" class="formulario-busqueda">
                <input type="text" name="busqueda" maxlength="100" placeholder="Buscar por lugar, actividad o categoría..." value="<?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?>" class="input-busqueda">
                <button type="submit" class="btn-submit btn-ancho-auto">Buscar</button>
            </form>

            <!-- RECOMENDACIÓN EQUIPO LEJOS DE CASA: Filtros rápidos para hacer más extenso y dinámico el catálogo -->
            <div class="filtros-rapidos">
                <a href="explorar.php" class="chip-filtro">✨ Ver Todo</a>
                <a href="explorar.php?busqueda=Calvillo" class="chip-filtro">📍 Calvillo</a>
                <a href="explorar.php?busqueda=San+Jos%C3%A9+de+Gracia" class="chip-filtro">📍 San José de Gracia</a>
                <a href="explorar.php?busqueda=Asientos" class="chip-filtro">📍 Real de Asientos</a>
                <a href="explorar.php?busqueda=Gastronom%C3%ADa" class="chip-filtro">🍲 Gastronomía</a>
                <a href="explorar.php?busqueda=Naturaleza" class="chip-filtro">🌲 Naturaleza</a>
                <a href="explorar.php?busqueda=Cultura" class="chip-filtro">🏛️ Cultura</a>
            </div>
        </section>

        <!-- ALERTA DE UX INTEGRADA -->
        <?php if (!empty($mensaje_agregado)): ?>
            <div class="<?php echo (strpos($mensaje_agregado, '⚠️') !== false) ? 'error-msg' : 'mensaje-exito'; ?>" style="text-align: center; margin-bottom: 20px;">
                <strong><?php echo htmlspecialchars($mensaje_agregado, ENT_QUOTES, 'UTF-8'); ?></strong>
                <br>
                <a href="itinerario.php" style="text-decoration: underline; font-size: 0.9em;">Ver mi itinerario</a>
            </div>
        <?php endif; ?>

        <section class="lista-experiencias">
            <?php if ($resultado && $resultado->num_rows > 0): ?>
                <?php while($row = $resultado->fetch_assoc()): 
                    $id_exp = (int)$row['id_experiencia'];
                    $nombre_mun = $row['nombre_municipio'] ?? 'Aguascalientes';
                    
                    // RECOMENDACIÓN PAWSY APP: Enlace directo a Google Maps y Calificación del lugar
                    $busqueda_maps = urlencode($row['nombre'] . ", " . $nombre_mun . ", Aguascalientes, Mexico");
                    $url_google_maps = "https://www.google.com/maps/search/?api=1&query=" . $busqueda_maps;
                    $calificacion_lugar = ($id_exp % 2 == 0) ? "4.9" : "4.8";
                ?>
                    <article class="card tarjeta-experiencia">
                        <img src="imagenes/<?php echo htmlspecialchars($row['imagen'] ?? 'placeholder.jpg', ENT_QUOTES, 'UTF-8'); ?>" 
                             alt="<?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?>" 
                             class="imagen-experiencia" 
                             onerror="this.src='imagenes/placeholder.jpg'">
                        
                        <div class="contenido-experiencia">
                            <!-- Título y Estrellas de Calificación -->
                            <div class="cabecera-experiencia">
                                <h3 class="titulo-experiencia"><?php echo htmlspecialchars($row['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <span class="badge-estrellas">★★★★★ (<?php echo $calificacion_lugar; ?>)</span>
                            </div>
                            
                            <p class="descripcion-corta">
                                <?php echo htmlspecialchars($row['descripcion'] ?? 'Sin descripción disponible.', ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            
                            <!-- Meta información + Botón de acceso directo a Google Maps -->
                            <div class="fila-meta-maps">
                                <p class="meta-experiencia">
                                    <strong>📍 <?php echo htmlspecialchars($nombre_mun, ENT_QUOTES, 'UTF-8'); ?></strong> &middot; 
                                    <?php echo htmlspecialchars($row['categoria'], ENT_QUOTES, 'UTF-8'); ?> &middot; 
                                    ⏱️ <?php echo htmlspecialchars((string)$row['duracion_horas'], ENT_QUOTES, 'UTF-8'); ?> h
                                </p>
                                <a href="<?php echo htmlspecialchars($url_google_maps, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener noreferrer" class="btn-google-maps">
                                    🗺️ Abrir en Google Maps
                                </a>
                            </div>
                            
                            <div class="flex-between">
                                <div class="precio-experiencia">
                                    $<?php echo number_format((float)$row['precio'], 2); ?>
                                </div>
                                
                                <form action="explorar.php" method="POST" class="form-en-linea">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="accion" value="agregar">
                                    <input type="hidden" name="id_experiencia" value="<?php echo $id_exp; ?>">
                                    <button type="submit" class="btn-agregar">Agregar al viaje</button>
                                </form>
                            </div>

                            <!-- RECOMENDACIÓN ADULTOS JÓVENES Y TOURS AGS: Críticas / Reseñas libres sin suscripción -->
                            <details class="caja-criticas">
                                <summary>💬 Ver reseñas y calificar lugar (Gratis sin suscripción)</summary>
                                
                                <?php if (!empty($_SESSION['resenas_usuarios'][$id_exp])): ?>
                                    <?php foreach ($_SESSION['resenas_usuarios'][$id_exp] as $critica): ?>
                                        <div class="comentario-item">
                                            <strong><?php echo htmlspecialchars($critica['usuario'] ?? 'Viajero Trekko', ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <span style="color: #D4AF37;"><?php echo str_repeat('★', max(1, min(5, (int)($critica['estrellas'] ?? 5)))); ?></span>
                                            <small style="color: #888;">(<?php echo htmlspecialchars($critica['fecha'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)</small>
                                            <p style="margin: 4px 0 0 0; color: #444;"><?php echo htmlspecialchars($critica['comentario'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="comentario-item">
                                        <strong>Turista Verificado</strong> <span style="color: #D4AF37;">★★★★★</span>
                                        <p style="margin: 4px 0 0 0; color: #444;">Excelente recorrido en <?php echo htmlspecialchars($nombre_mun, ENT_QUOTES, 'UTF-8'); ?>, 100% recomendado para ir en fin de semana.</p>
                                    </div>
                                <?php endif; ?>

                                <form action="explorar.php" method="POST" class="form-critica">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="accion" value="calificar">
                                    <input type="hidden" name="id_experiencia" value="<?php echo $id_exp; ?>">
                                    
                                    <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                        <label style="font-weight: bold; font-size: 0.85rem;">Tu calificación:</label>
                                        <select name="estrellas" style="padding: 6px; border-radius: 6px; border: 1px solid var(--color-dorado);">
                                            <option value="5">★★★★★ (5 - Excelente)</option>
                                            <option value="4">★★★★☆ (4 - Muy bueno)</option>
                                            <option value="3">★★★☆☆ (3 - Regular)</option>
                                            <option value="2">★★☆☆☆ (2 - Malo)</option>
                                            <option value="1">★☆☆☆☆ (1 - Pésimo)</option>
                                        </select>
                                    </div>
                                    <input type="text" name="comentario" maxlength="300" placeholder="Escribe tu crítica o recomendación de este lugar..." required style="padding: 8px 12px; border-radius: 6px; border: 1px solid #ccc;">
                                    <button type="submit" class="btn-agregar" style="padding: 6px 16px; font-size: 0.85rem; align-self: flex-end;">Publicar crítica</button>
                                </form>
                            </details>
                        </div>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="panel-blanco texto-centrado">
                    <p class="texto-secundario">No se encontraron experiencias que coincidan con "<strong><?php echo htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8'); ?></strong>".</p>
                    <a href="explorar.php" class="btn-submit btn-ancho-auto boton-enlace" style="display: inline-block; margin-top: 10px; text-decoration: none; color: white;">Ver todas las experiencias</a>
                </div>
            <?php endif; ?>
        </section>

        <footer class="footer-identidad">
            <strong>¿Por qué Trekko?</strong> Nuestro nombre une la aventura de recorrer caminos (<em>Trek</em>) con el orgullo histórico e industrial de los talleres ferrocarrileros de Aguascalientes. 🚂✨
        </footer>
    </main>

    <!-- Script de Google Translate -->
    <script type="text/javascript">
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'es',
                includedLanguages: 'en,fr,de,pt,es',
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE
            }, 'google_translate_element');
        }
    </script>
    <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

</body>
</html>