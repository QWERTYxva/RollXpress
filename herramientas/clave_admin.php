<?php
// Crea un administrador o cambia su contraseña. Solo funciona desde la terminal:
//   php herramientas/clave_admin.php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}
require_once __DIR__ . '/../db.php';

function preguntar(string $texto): string
{
    echo $texto;
    return rtrim((string)fgets(STDIN), "\r\n");
}

$email = trim(preguntar('Correo del administrador: '));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Ese correo no es válido.\n");
}
$clave = preguntar('Contraseña nueva (mínimo 10 caracteres, se verá al escribir): ');
if (strlen($clave) < 10) {
    exit("La contraseña es demasiado corta. No se cambió nada.\n");
}
if ($clave !== preguntar('Repite la contraseña: ')) {
    exit("Las contraseñas no coinciden. No se cambió nada.\n");
}

$hash = password_hash($clave, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("SELECT id FROM administradores WHERE email = ?");
$stmt->execute([$email]);
if ($id = $stmt->fetchColumn()) {
    $pdo->prepare("UPDATE administradores SET password = ?, intentos = 0, bloqueado_hasta = NULL WHERE id = ?")->execute([$hash, $id]);
    echo "Listo: contraseña cambiada para $email.\n";
} else {
    $nombre = trim(preguntar('Nombre: ')) ?: 'Administrador';
    $pdo->prepare("INSERT INTO administradores (nombre, email, password) VALUES (?, ?, ?)")->execute([$nombre, $email, $hash]);
    echo "Listo: administrador $email creado.\n";
}
