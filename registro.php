<?php
// registro.php - Versión con campo de Dirección
require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'datos_usuario.php';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = leer_datos_usuario();
    $password = texto_post('password');
    $error = error_en_datos($datos)
        ?? error_en_clave_nueva($password, texto_post('password_confirm'))
        ?? (correo_en_uso($pdo, $datos['email']) ? 'Este correo electrónico ya está registrado.' : null);

    if ($error === null) {
        $pdo->prepare("INSERT INTO usuarios (nombre, email, password, telefono, direccion) VALUES (?, ?, ?, ?, ?)")
            ->execute([$datos['nombre'], $datos['email'], password_hash($password, PASSWORD_DEFAULT), $datos['telefono'], $datos['direccion']]);
        header('Location: login.php?registro=exitoso' . str_replace('?', '&', destino_login()[1]));
        exit();
    }
    $mensaje = '<div class="form-message error" role="alert">' . htmlspecialchars($error) . '</div>';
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
    <?php $previo = fn(string $campo) => htmlspecialchars(texto_post($campo)); ?>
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
