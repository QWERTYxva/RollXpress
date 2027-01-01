<?php
// registro.php - Versión con campo de Dirección
require_once __DIR__ . '/sesion.php';
require_once 'db.php';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $telefono = trim($_POST['telefono']);
    $direccion = trim($_POST['direccion']); // Nuevo campo

    if (empty($nombre) || empty($email) || empty($password) || empty($telefono) || empty($direccion)) {
        $mensaje = '<div class="form-message error">Todos los campos son obligatorios.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = '<div class="form-message error">El correo electrónico no es válido.</div>';
    } elseif (strlen($password) < 8) {
        $mensaje = '<div class="form-message error">La contraseña debe tener al menos 8 caracteres.</div>';
    } elseif ($password !== ($_POST['password_confirm'] ?? '')) {
        $mensaje = '<div class="form-message error">Las contraseñas no coinciden.</div>';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $mensaje = '<div class="form-message error">Este correo electrónico ya está registrado.</div>';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            // Query actualizado para incluir la dirección
            $sql = "INSERT INTO usuarios (nombre, email, password, telefono, direccion) VALUES (?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute([$nombre, $email, $hashed_password, $telefono, $direccion])) {
                header('Location: login.php?registro=exitoso' . str_replace('?', '&', destino_login()[1]));
                exit();
            } else {
                $mensaje = '<div class="form-message error">Hubo un error al crear tu cuenta.</div>';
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
    <title>Crear cuenta - RollXpress</title>
    <?php include 'estilos.php'; ?>
    <link rel="stylesheet" href="css/styleslogin.css?v=4.2">
</head>
<body class="acceso">
    <?php $previo = fn(string $campo) => htmlspecialchars($_POST[$campo] ?? ''); ?>
    <main class="acceso-caja">
        <a href="index.php" aria-label="RollXpress, ir al inicio"><?php include 'logo.php'; ?></a>
        <h1>Crear cuenta</h1>
        <p>Guardamos tu dirección para que pedir sea más rápido.</p>
        <?php echo $mensaje; ?>
        <form action="registro.php<?php echo destino_login()[1]; ?>" method="POST">
            <div class="form-group">
                <label for="nombre">Nombre y apellido</label>
                <input type="text" id="nombre" name="nombre" autocomplete="name" value="<?php echo $previo('nombre'); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" autocomplete="email" value="<?php echo $previo('email'); ?>" required>
            </div>
            <div class="form-group">
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" autocomplete="tel" placeholder="912345678" value="<?php echo $previo('telefono'); ?>" required>
            </div>
            <div class="form-group">
                <label for="direccion">Dirección de entrega</label>
                <input type="text" id="direccion" name="direccion" autocomplete="street-address" placeholder="Calle, número y comuna" value="<?php echo $previo('direccion'); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" aria-describedby="ayuda-clave" required>
                <p class="form-ayuda" id="ayuda-clave">Mínimo 8 caracteres.</p>
            </div>
            <div class="form-group">
                <label for="password_confirm">Repite la contraseña</label>
                <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Crear cuenta</button>
        </form>
        <p class="acceso-pie">¿Ya tienes cuenta? <a href="login.php<?php echo destino_login()[1]; ?>">Iniciar sesión</a></p>
    </main>
</body>
</html>
