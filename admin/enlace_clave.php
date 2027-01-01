<?php
// admin/enlace_clave.php - Crea un enlace para que un cliente cambie su contraseña
require_once 'seguridad.php';
require_once '../recuperacion.php';
exigir_post();

$stmt = $pdo->prepare("SELECT id, nombre, telefono FROM usuarios WHERE id = ? AND is_admin = 0");
$stmt->execute([(int)($_POST['id'] ?? 0)]);
$cliente = $stmt->fetch();
$enlace = $cliente ? crear_enlace_clave($pdo, $cliente['id']) : null;
if ($enlace) {
    $_SESSION['enlace_clave'] = [$cliente['nombre'], $cliente['telefono'], $enlace];
} else {
    avisar($cliente ? 'Falta la dirección de la tienda (SITE_URL) en config.local.php.' : 'Ese cliente ya no existe.', 'error');
}
header('Location: usuarios.php');
