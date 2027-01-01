<?php
// admin/login.php
require_once 'sesion.php';
require_once '../db.php';

if (admin_actual($pdo)) {
    header('Location: index.php');
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("SELECT *, (bloqueado_hasta IS NOT NULL AND bloqueado_hasta > NOW()) AS bloqueado FROM administradores WHERE email = ?");
    $stmt->execute([trim((string)($_POST['email'] ?? ''))]);
    $cuenta = $stmt->fetch();

    if ($cuenta && $cuenta['bloqueado']) {
        $error = 'Demasiados intentos. Espera 5 minutos y vuelve a probar.';
    } elseif ($cuenta && password_verify((string)($_POST['password'] ?? ''), $cuenta['password'])) {
        $pdo->prepare("UPDATE administradores SET intentos = 0, bloqueado_hasta = NULL WHERE id = ?")->execute([$cuenta['id']]);
        abrir_sesion_admin($cuenta);
        header('Location: index.php');
        exit();
    } else {
        if ($cuenta) {
            // Al quinto fallo seguido, la cuenta se bloquea 5 minutos.
            $pdo->prepare(
                "UPDATE administradores
                 SET bloqueado_hasta = IF(intentos >= 4, NOW() + INTERVAL 5 MINUTE, NULL), intentos = IF(intentos >= 4, 0, intentos + 1)
                 WHERE id = ?"
            )->execute([$cuenta['id']]);
        }
        $error = 'Correo o contraseña incorrectos.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso - Panel de Administración</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="admin_styles.css?v=3.0">
</head>
<body class="login-body">

<div class="login-box">
    <img src="../img/logo.svg" alt="RollXpress" class="login-logo">
    <h2>Acceso al Panel</h2>

    <?php if ($error): ?>
        <p class="error-message" role="alert"><?php echo e($error); ?></p>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <div class="input-group">
            <label for="email">Correo Electrónico</label>
            <input type="email" name="email" id="email" autocomplete="username" required>
        </div>
        <div class="input-group">
            <label for="password">Contraseña</label>
            <input type="password" name="password" id="password" autocomplete="current-password" required>
        </div>
        <button type="submit">Ingresar</button>
    </form>
</div>

</body>
</html>
