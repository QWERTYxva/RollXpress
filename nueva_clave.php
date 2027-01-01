<?php
// nueva_clave.php - Crea la contraseña nueva con el enlace que recibió el cliente
require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'datos_usuario.php';
require_once 'intentos.php';
require_once 'recuperacion.php';

header('Referrer-Policy: no-referrer'); // la dirección lleva el token: no se comparte con otros sitios

$token = $_SERVER['REQUEST_METHOD'] === 'POST' ? texto_post('token') : ($_GET['token'] ?? '');
$usuario = is_string($token) ? usuario_de_enlace($pdo, $token) : null;
$error = null;

if ($usuario && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nueva = texto_post('password');
    $error = error_en_clave_nueva($nueva, texto_post('password_confirm'));
    if ($error === null) {
        guardar_clave($pdo, $usuario['id'], $nueva);
        intentos_borrar($pdo, intentos_clave('login', $usuario['email']));
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['huella']);
        session_regenerate_id(true);
        $_SESSION['flash_message'] = 'Contraseña cambiada. Ya puedes iniciar sesión.';
        header('Location: login.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contraseña nueva - RollXpress</title>
    <?php include 'estilos.php'; ?>
    <link rel="stylesheet" href="css/styleslogin.css?v=4.2">
</head>
<body class="acceso">
    <main class="acceso-caja">
        <a href="index.php" aria-label="RollXpress, ir al inicio"><?php include 'logo.php'; ?></a>
        <h1>Contraseña nueva</h1>
        <?php if (!$usuario): ?>
        <div class="form-message error" role="alert">Este enlace ya se usó o venció.</div>
        <a href="recuperar.php" class="btn btn-primary btn-lg btn-block">Pedir otro enlace</a>
        <?php else: ?>
        <p>Para la cuenta <?php echo htmlspecialchars($usuario['email']); ?></p>
        <?php if ($error): ?><div class="form-message error" role="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form action="nueva_clave.php" method="POST">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="email" name="email" autocomplete="username" value="<?php echo htmlspecialchars($usuario['email']); ?>" hidden readonly>
            <div class="form-group">
                <label for="password">Contraseña nueva</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="ayuda-clave" required>
                <p class="form-ayuda" id="ayuda-clave">Mínimo 8 caracteres.</p>
            </div>
            <div class="form-group">
                <label for="password_confirm">Repite la contraseña</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Guardar contraseña</button>
        </form>
        <?php endif; ?>
    </main>
</body>
</html>
