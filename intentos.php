<?php
// intentos.php - Frena a quien prueba muchas veces seguidas. Cada cuenta de intentos dura 15 minutos.

const INTENTOS_MINUTOS = 15;

function intentos_clave(string $tipo, string $valor): string
{
    return hash('sha256', $tipo . '|' . mb_strtolower(trim($valor)));
}

// Minutos que faltan para volver a probar, o 0 si puede hacerlo. $limites: [clave => máximo de intentos]
function intentos_espera(PDO $pdo, array $limites): int
{
    $stmt = $pdo->prepare("SELECT GREATEST(1, CEIL(TIMESTAMPDIFF(SECOND, NOW(), expira) / 60)) FROM intentos WHERE clave = ? AND cantidad >= ? AND expira > NOW()");
    $espera = 0;
    foreach ($limites as $clave => $maximo) {
        $stmt->execute([$clave, $maximo]);
        $espera = max($espera, (int)$stmt->fetchColumn());
    }
    return $espera;
}

function intentos_sumar(PDO $pdo, array $limites): void
{
    $pdo->exec("DELETE FROM intentos WHERE expira <= NOW()");
    $stmt = $pdo->prepare(
        "INSERT INTO intentos (clave, cantidad, expira) VALUES (?, 1, NOW() + INTERVAL " . INTENTOS_MINUTOS . " MINUTE)
         ON DUPLICATE KEY UPDATE cantidad = cantidad + 1"
    );
    foreach (array_keys($limites) as $clave) {
        $stmt->execute([$clave]);
    }
}

function intentos_borrar(PDO $pdo, string $clave): void
{
    $pdo->prepare("DELETE FROM intentos WHERE clave = ?")->execute([$clave]);
}
