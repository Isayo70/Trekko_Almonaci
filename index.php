<?php
include 'bootstrap.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trekko | Descubre, Explora, Disfruta</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
    <style>
        /* Estilos específicos para el Diseño Cálido / Terracota en index.php */
        :root {
            --color-marfil: #F9F6F0;
            --color-terracota: #C85A32;
            --color-terracota-hover: #A74723;
            --color-dorado: #D4AF37;
        }

        body {
            background-color: var(--color-marfil);
        }

        .hero-portada {
            background: linear-gradient(rgba(0, 0, 0, 0.45), rgba(0, 0, 0, 0.55)), url('imagenes/fondo_.jpg') center/cover no-repeat;
            border-radius: 16px;
            padding: 4rem 2rem;
            text-align: center;
            color: white;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            margin-bottom: 2rem;
        }

        .hero-portada h2 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .subtitulo-hero {
            font-size: 1.05rem;
            margin-bottom: 1.5rem;
            color: #f0e6d2;
            font-weight: normal;
        }

        .btn-planea {
            display: inline-block;
            background-color: var(--color-terracota);
            color: white;
            padding: 14px 30px;
            font-size: 1.1rem;
            font-weight: bold;
            text-decoration: none;
            border-radius: 50px;
            box-shadow: 0 4px 15px rgba(200, 90, 50, 0.4);
            transition: all 0.3s ease;
            border: 2px solid var(--color-dorado);
        }

        .btn-planea:hover {
            background-color: var(--color-terracota-hover);
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(200, 90, 50, 0.6);
        }

        .card-cálida {
            background: #ffffff;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            font-weight: bold;
            color: var(--color-terracota);
            border: 1px solid rgba(212, 175, 55, 0.3);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .card-cálida:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(200, 90, 50, 0.15);
            background-color: #fffaf5;
        }

        /* NUEVO: Estilos para la Guía de Uso Rápido */
        .guia-uso {
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(212, 175, 55, 0.3);
            box-shadow: 0 6px 20px rgba(0,0,0,0.05);
            text-align: center;
        }

        .guia-uso h3 {
            color: var(--color-terracota);
            margin-top: 0;
            font-size: 1.5rem;
        }

        .pasos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 1.5rem;
        }

        .paso-item {
            background: #fffdf9;
            padding: 20px 15px;
            border-radius: 12px;
            border: 1px dashed var(--color-dorado);
        }

        .paso-numero {
            background: var(--color-terracota);
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 10px;
            box-shadow: 0 2px 6px rgba(200, 90, 50, 0.3);
        }

        .paso-item h4 {
            margin: 5px 0 8px 0;
            color: #333;
        }

        .paso-item p {
            margin: 0;
            font-size: 0.9rem;
            color: #666;
            line-height: 1.4;
        }

        .recomendados-cálidos {
            background: #fffdf9;
            padding: 25px 20px;
            border-radius: 12px;
            text-align: center;
            border: 1px dashed var(--color-dorado);
            box-shadow: 0 4px 10px rgba(0,0,0,0.03);
            margin-bottom: 2rem;
        }

        .estrellas-doradas {
            color: var(--color-dorado);
            font-size: 0.95rem;
            margin-left: 4px;
        }

        /* Estilo para el Traductor en el Header */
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
            
            <?php if (isset($_SESSION['id_usuario'])): ?>
                <a href="logout.php">Salir (<?php echo htmlspecialchars($_SESSION['nombre']); ?>)</a>
            <?php else: ?>
                <a href="login.php">Entrar</a>
            <?php endif; ?>

            <!-- RECOMENDACIÓN: Cambio de idioma / Traductor -->
            <div id="google_translate_element" class="traductor-box" title="Cambiar idioma"></div>
        </nav>
    </header>

    <main>
        <!-- SECCIÓN PORTADA HERO CON ESTILO CÁLIDO Y FOTO AMPLIA -->
        <section class="hero-portada">
            <h2>Descubre la magia de Aguascalientes</h2>
            <p class="subtitulo-hero">Conecta con nuestra tradición ferroviaria, explora Pueblos Mágicos y gana recompensas gratis.</p>
            <form action="explorar.php" method="GET" style="margin-bottom: 2rem;">
                <input type="text" name="busqueda" placeholder="Buscar lugares, actividades..." style="width: 70%; padding: 12px 20px; border-radius: 30px; border: none; font-size: 1rem; box-shadow: 0 4px 10px rgba(0,0,0,0.2);">
            </form>
            <a href="explorar.php" class="btn-planea">✨ Planea tu viaje</a>
        </section>

        <!-- SECCIÓN DE CATEGORÍAS -->
        <section class="categorias">
            <a href="explorar.php?busqueda=Naturaleza y aventura" class="card-cálida" style="text-decoration: none;">🌲 Naturaleza y aventura</a>
            <a href="explorar.php?busqueda=Gastronomía" class="card-cálida" style="text-decoration: none;">🍲 Gastronomía</a>
            <a href="explorar.php?busqueda=Cultura e historia" class="card-cálida" style="text-decoration: none;">🏛️ Cultura e historia</a>
            <a href="explorar.php?busqueda=Hospedaje" class="card-cálida" style="text-decoration: none;">🏡 Hospedaje</a>
        </section>

        <!-- RECOMENDACIÓN EQUIPO ADULTOS JÓVENES: Guía de uso de la aplicación -->
        <section class="guia-uso">
            <h3>📖 Guía Rápida: ¿Cómo funciona Trekko?</h3>
            <p style="color: #666; font-size: 0.95rem; margin-bottom: 10px;">Sin suscripciones ni cargos ocultos. Disfruta Aguascalientes en 3 sencillos pasos:</p>
            <div class="pasos-grid">
                <div class="paso-item">
                    <div class="paso-numero">1</div>
                    <h4>Explora</h4>
                    <p>Busca actividades, rutas gastronómicas o cabañas por municipio y agrégalas a tu carrito.</p>
                </div>
                <div class="paso-item">
                    <div class="paso-numero">2</div>
                    <h4>Arma tu Itinerario</h4>
                    <p>Guarda tu viaje calculando tiempo y presupuesto. Si cambias de opinión, cancela sin costo.</p>
                </div>
                <div class="paso-item">
                    <div class="paso-numero">3</div>
                    <h4>Gana Recompensas</h4>
                    <p>Acumula puntos por cada municipio visitado y canjéalos por descuentos y comida gratis en negocios locales.</p>
                </div>
            </div>
        </section>

        <!-- SECCIÓN RECOMENDADOS CON CALIFICACIÓN (RECOMENDACIÓN PAWSY APP) -->
        <section class="recomendados-cálidos">
            <h3 style="color: var(--color-terracota); margin-top: 0;">🌟 Destinos Mejor Calificados</h3>
            <p style="font-size: 1.05rem;">
                <a href="explorar.php?busqueda=Calvillo" style="text-decoration: none; color: var(--color-terracota); font-weight: bold;">
                    📍 Calvillo <span class="estrellas-doradas">★★★★★ (4.9)</span>
                </a> 
                &nbsp;&middot;&nbsp; 
                <a href="explorar.php?busqueda=San José de Gracia" style="text-decoration: none; color: var(--color-terracota); font-weight: bold;">
                    📍 San José de Gracia <span class="estrellas-doradas">★★★★★ (4.8)</span>
                </a>
            </p>
        </section>

        <!-- JUSTIFICACIÓN DE IDENTIDAD (RECOMENDACIÓN EQUIPO OEPA) -->
        <footer class="footer-identidad">
            <strong>¿Por qué Trekko?</strong> Nuestro nombre une la aventura de recorrer caminos (<em>Trek</em>) con el orgullo histórico e industrial de los talleres ferrocarrileros de Aguascalientes. 🚂✨
        </footer>
    </main>

    <!-- Script de Google Translate para cambio de idioma automático -->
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