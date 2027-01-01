<?php
// sesion.php - Sesión de los clientes. El panel usa la suya: admin/sesion.php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Huella de la contraseña: al cambiarla, las sesiones abiertas con la anterior dejan de valer
function huella_clave(string $hash): string
{
    return hash('sha256', $hash);
}

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/db.php';
    $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    if (!hash_equals(huella_clave((string)$stmt->fetchColumn()), $_SESSION['huella'] ?? '')) {
        unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['huella']);
    }
}


// Página a la que se vuelve después de iniciar sesión (?redirect=...). Solo valores conocidos.
function destino_login(): array
{
    $destinos = ['checkout' => 'checkout.php', 'menu' => 'menu.php', 'roll' => 'personalizado.php'];
    $clave = $_GET['redirect'] ?? '';
    return is_string($clave) && isset($destinos[$clave])
        ? [$destinos[$clave], '?redirect=' . $clave]
        : ['index.php', ''];
}
