<?php
require_once 'bootstrap.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$mensaje_error = '';
$mensaje_exito = '';

$nombre = '';
$correo = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    validar_csrf();

    $nombre   = post_str('nombre');
    $correo   = post_str('correo');
    $password = post_raw_str('password');

    if ($nombre === '' || $correo === '' || $password === '') {
        $mensaje_error = "Por favor completa todos los campos.";
    } elseif (mb_strlen($nombre, 'UTF-8') > 100 || mb_strlen($correo, 'UTF-8') > 100) {
        $mensaje_error = "El nombre y el correo no pueden superar los 100 caracteres.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje_error = "Por favor ingresa un correo electrónico válido.";
    } elseif (strlen($password) < 8 || !preg_match("/[0-9]/", $password) || !preg_match("/[a-zA-Z]/", $password)) {
        $mensaje_error = "La contraseña debe tener al menos 8 caracteres e incluir letras y números.";
    } else {
        try {
            $stmt_check = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE correo = ?");
            $stmt_check->bind_param("s", $correo);
            $stmt_check->execute();
            $resultado_check = $stmt_check->get_result();

            if ($resultado_check->num_rows > 0) {
                $mensaje_error = "Ese correo ya está registrado. Intenta iniciar sesión.";
            } else {
                $password_hashed = password_hash($password, PASSWORD_DEFAULT);
                $tipo_usuario = 'visitante';

                $stmt = $conexion->prepare("INSERT INTO usuarios (nombre, correo, password, tipo_usuario) VALUES (?, ?, ?, ?)");
                $stmt->bind_param("ssss", $nombre, $correo, $password_hashed, $tipo_usuario);

                if ($stmt->execute()) {
                    $mensaje_exito = "¡Cuenta creada con éxito! <br><br><a href='login.php' style='color: #28a745; text-decoration: underline; font-size: 1.1em;'>Haz clic aquí para iniciar sesión</a>";
                    $nombre = '';
                    $correo = '';
                } else {
                    $mensaje_error = "Ocurrió un error al crear la cuenta. Inténtalo más tarde.";
                }
                $stmt->close();
            }
            $stmt_check->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                $mensaje_error = "Ese correo ya está registrado. Intenta iniciar sesión.";
            } elseif ($e->getCode() === 1406) {
                $mensaje_error = "Alguno de los datos excede la longitud máxima permitida.";
            } else {
                $mensaje_error = "Ocurrió un error al crear la cuenta. Inténtalo más tarde.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | Trekko</title>
    <link rel="stylesheet" href="estilos.css?v=<?php echo time(); ?>">
</head>
<body>
    <header>
        <div class="logo">
            <h1><a href="index.php" class="logo-link">Trekko</a></h1>
        </div>
        <nav>
            <a href="explorar.php">Explorar</a>
            <a href="login.php">Entrar</a>
        </nav>
    </header>

    <main>
        <div class="login-container">
            <h2>Crear Cuenta</h2>
            
            <?php if($mensaje_error): ?>
                <div class="error-msg"><?php echo htmlspecialchars($mensaje_error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            
            <?php if($mensaje_exito): ?>
                <div class="mensaje-exito"><?php echo $mensaje_exito; ?></div>
            <?php else: ?>
                <form action="registro.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                    
                    <input type="text" name="nombre" maxlength="100" placeholder="Tu nombre completo" value="<?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>" required>
                    <input type="email" name="correo" maxlength="100" placeholder="Tu correo electrónico" value="<?php echo htmlspecialchars($correo, ENT_QUOTES, 'UTF-8'); ?>" required>
                    <input type="password" name="password" placeholder="Crea una contraseña segura" required>
                    
                    <button type="submit" class="btn-submit">Registrarme</button>
                </form>
            <?php endif; ?>
            
            <div class="enlace-registro">
                ¿Ya tienes cuenta? <a href="login.php">Inicia sesión aquí</a>
            </div>
        </div>
    </main>
</body>
</html>