<?php

require_once __DIR__ . '/sesion.php';


if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

require 'db.php';
$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = 'Email y contraseña son obligatorios.';
    } else {
        $sql = "SELECT id, nombre, password FROM usuarios WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['nombre'];
            header('Location: ' . destino_login()[0]);
            exit();
        } else {
            $error = 'Email o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - RollXpress</title>
    <?php include 'estilos.php'; ?>
    <link rel="stylesheet" href="css/styleslogin.css?v=4.2">
</head>
<body class="acceso">
    <main class="acceso-caja">
        <a href="index.php" aria-label="RollXpress, ir al inicio"><?php include 'logo.php'; ?></a>
        <h1>Iniciar sesión</h1>
        <p><?php echo destino_login()[1] ? 'Entra a tu cuenta para seguir con tu pedido.' : 'Entra a tu cuenta para pedir.'; ?></p>

        <?php if (($_GET['registro'] ?? '') === 'exitoso'): ?>
        <div class="form-message success" role="status">Cuenta creada. Ya puedes iniciar sesión.</div>
        <?php endif; ?>
        <?php if (isset($_SESSION['flash_message'])): ?>
        <div class="form-message success" role="status"><?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="form-message error" role="alert"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="login.php<?php echo destino_login()[1]; ?>" method="POST">
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" autocomplete="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Iniciar sesión</button>
        </form>
        <p class="acceso-pie">¿No tienes cuenta? <a href="registro.php<?php echo destino_login()[1]; ?>">Crear cuenta</a></p>
    </main>
</body>
</html>
