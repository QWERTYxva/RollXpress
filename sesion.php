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


// Página a la que se vuelve después de iniciar sesión (?redirect=...). Solo valores conocidos.
function destino_login(): array
{
    $destinos = ['checkout' => 'checkout.php', 'menu' => 'menu.php', 'roll' => 'personalizado.php'];
    $clave = $_GET['redirect'] ?? '';
    return is_string($clave) && isset($destinos[$clave])
        ? [$destinos[$clave], '?redirect=' . $clave]
        : ['index.php', ''];
}
