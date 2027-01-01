<?php
// recuperacion.php - Enlaces para crear una contraseña nueva. Los usan recuperar.php, nueva_clave.php y el panel

const RECUPERACION_MINUTOS = 60;

// Dirección pública de la tienda. Fuera de tu computador debe estar en SITE_URL: el nombre
// que envía el navegador se puede falsificar, y el enlace llevaría a otro sitio.
function url_tienda(): ?string
{
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/');
    }
    $host = $_SERVER['HTTP_HOST'] ?? '';
    return preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host) ? 'http://' . $host : null;
}

// Crea el enlace y anula el anterior. En la base de datos queda solo su huella. Devuelve null si falta SITE_URL.
function crear_enlace_clave(PDO $pdo, int $usuario_id): ?string
{
    $url = url_tienda();
    if ($url === null) {
        error_log('Recuperar contraseña: falta SITE_URL en config.local.php');
        return null;
    }
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("REPLACE INTO recuperaciones (usuario_id, token_hash, expira) VALUES (?, ?, NOW() + INTERVAL " . RECUPERACION_MINUTOS . " MINUTE)")
        ->execute([$usuario_id, hash('sha256', $token)]);
    return "$url/nueva_clave.php?token=$token";
}

// Cliente al que pertenece un enlace vigente, o null
function usuario_de_enlace(PDO $pdo, string $token): ?array
{
    $stmt = $pdo->prepare("SELECT u.id, u.email, u.password FROM recuperaciones r JOIN usuarios u ON u.id = r.usuario_id WHERE r.token_hash = ? AND r.expira > NOW()");
    $stmt->execute([hash('sha256', $token)]);
    return $stmt->fetch() ?: null;
}
