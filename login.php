<?php
// bootstrap.php ya incluye la conexión, inicia la sesión y genera el token CSRF
require_once 'bootstrap.php';

$mensaje_error = '';
$correo = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Validación de seguridad CSRF
    validar_csrf();

    $correo = post_str('correo');
    $password_ingresado = post_raw_str('password');

    if ($correo === '' || $password_ingresado === '') {
        $mensaje_error = "Correo o contraseña incorrectos.";
    } else {
        $stmt = $conexion->prepare("SELECT id_usuario, nombre, password FROM usuarios WHERE correo = ?");
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $resultado = $stmt->get_result();

        $login_exitoso = false;

        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();

            // SEGURIDAD ESTRICTA: Solo verificar contra el hash de la base de datos
            if (password_verify($password_ingresado, $usuario['password'])) {
                $login_exitoso = true;

                // REGENERACIÓN DE SESIÓN: Previene ataques de Session Fixation
                session_regenerate_id(true);

                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre'] = $usuario['nombre'];

                header("Location: explorar.php");
                exit();
            }
        }

        // Mensaje genérico para no dar pistas a atacantes
        if (!$login_exitoso) {
            $mensaje_error = "Correo o contraseña incorrectos.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
</head>
<body>
    <header>
        <div class="logo">
            <h1><a href="index.php" class="logo-link">Trekko</a></h1>
        </div>
        <nav>
            <a href="explorar.php">Explorar</a>
            <a href="registro.php">Registrarse</a>
        </nav>
    </header>

    <main>
        <div class="login-container">
            <h2>Iniciar Sesión</h2>
            
            <?php if($mensaje_error): ?>
                <div class="error-msg"><?php echo htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            
            <form action="login.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                
                <input type="email" name="correo" placeholder="Tu correo electrónico" value="<?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?>" required>
                <input type="password" name="password" placeholder="Tu contraseña" required>
                
                <button type="submit" class="btn-submit">Entrar</button>
            </form>
            
            <div class="enlace-registro">
                ¿No tienes cuenta? <a href="registro.php">Regístrate aquí</a>
            </div>
        </div>
    </main>
</body>
</html>