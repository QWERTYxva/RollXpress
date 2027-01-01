<?php
// recuperar.php - El cliente pide un enlace para crear una contraseña nueva
require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'datos_usuario.php';
require_once 'intentos.php';
require_once 'recuperacion.php';
require_once 'correo.php';

$error = '';
$enviado = false;
$email = trim(texto_post('email'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && correo_configurado()) {
    $limites = [intentos_clave('recuperar', $email) => 3, intentos_clave('recuperar-ip', $_SERVER['REMOTE_ADDR']) => 15];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Escribe el correo de tu cuenta.';
    } elseif ($espera = intentos_espera($pdo, $limites)) {
        $error = "Ya pediste varios enlaces. Espera $espera min para pedir otro.";
    } else {
        intentos_sumar($pdo, $limites);
        $stmt = $pdo->prepare("SELECT id, nombre, email FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        $usuario = $stmt->fetch();
        $enlace = $usuario ? crear_enlace_clave($pdo, $usuario['id']) : null;
        if ($enlace) {
            $nombre = htmlspecialchars($usuario['nombre']);
            enviar_correo(
                $usuario['email'],
                'Crea una contraseña nueva',
                "<p>Hola, $nombre:</p><p>Usa este enlace para crear una contraseña nueva. Sirve una sola vez, durante una hora.</p>
                 <p><a href=\"$enlace\">Crear contraseña nueva</a></p><p>Si no lo pediste, ignora este correo: tu contraseña sigue igual.</p>",
                "Hola, {$usuario['nombre']}:\n\nUsa este enlace para crear una contraseña nueva. Sirve una sola vez, durante una hora.\n\n$enlace\n\nSi no lo pediste, ignora este correo: tu contraseña sigue igual."
            );
        }
        $enviado = true; // El mensaje es el mismo exista o no la cuenta
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recupera tu cuenta - RollXpress</title>
    <?php include 'estilos.php'; ?>
    <link rel="stylesheet" href="css/styleslogin.css?v=4.2">
</head>
<body class="acceso">
    <main class="acceso-caja">
        <a href="index.php" aria-label="RollXpress, ir al inicio"><?php include 'logo.php'; ?></a>
        <h1>Recupera tu cuenta</h1>
        <?php if (!correo_configurado()): ?>
        <p>Escríbenos por WhatsApp desde el teléfono de tu cuenta y te enviamos un enlace para crear una contraseña nueva.</p>
        <a href="https://wa.me/56982684951" class="btn btn-primary btn-lg btn-block">Escribir por WhatsApp</a>
        <?php elseif ($enviado): ?>
        <div class="form-message success" role="status">Si ese correo tiene una cuenta, te enviamos un enlace. Dura una hora.</div>
        <p>¿No llega? Revisa el correo no deseado o <a href="https://wa.me/56982684951">escríbenos por WhatsApp</a>.</p>
        <?php else: ?>
        <p>Te enviamos un enlace para crear una contraseña nueva.</p>
        <?php if ($error): ?><div class="form-message error" role="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form action="recuperar.php" method="POST">
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" autocomplete="email" value="<?php echo htmlspecialchars($email); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Enviar enlace</button>
        </form>
        <?php endif; ?>
        <p class="acceso-pie"><a href="login.php">Volver a iniciar sesión</a></p>
    </main>
</body>
</html>
