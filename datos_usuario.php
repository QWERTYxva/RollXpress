<?php
// datos_usuario.php - Reglas para los datos de una cuenta. Las comparten registro.php y perfil.php

const CLAVE_MINIMO = 8;
const CLAVE_INTENTOS = 5;          // intentos fallidos antes de bloquear los cambios
const CLAVE_BLOQUEO_SEGUNDOS = 300;

function texto_post(string $campo): string
{
    $valor = $_POST[$campo] ?? '';
    return is_string($valor) ? $valor : '';
}

// Lee los datos personales del formulario. El teléfono queda en 9 dígitos, sin +56, espacios ni guiones.
function leer_datos_usuario(): array
{
    $telefono = preg_replace('/[\s().-]/', '', texto_post('telefono'));
    return [
        'nombre' => trim(preg_replace('/\s+/u', ' ', texto_post('nombre')) ?? ''),
        'email' => trim(texto_post('email')),
        'telefono' => preg_replace('/^(\+?56)(?=\d{9}$)/', '', $telefono),
        'direccion' => trim(texto_post('direccion')),
    ];
}

// Devuelve el mensaje de error, o null si los datos sirven
function error_en_datos(array $d): ?string
{
    return match (true) {
        in_array('', $d, true) => 'Todos los campos son obligatorios.',
        mb_strlen($d['nombre']) < 3 || mb_strlen($d['nombre']) > 100 || !preg_match('/^[\p{L}\p{M}\' .-]+$/u', $d['nombre'])
            => 'Escribe tu nombre solo con letras.',
        strlen($d['email']) > 100 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL) => 'El correo electrónico no es válido.',
        !preg_match('/^[2-9]\d{8}$/', $d['telefono']) => 'El teléfono debe tener 9 dígitos, por ejemplo 912345678.',
        mb_strlen($d['direccion']) < 6 || mb_strlen($d['direccion']) > 255 || !preg_match('/\d|s\/n/i', $d['direccion'])
            => 'Escribe la dirección completa, con calle y número.',
        default => null,
    };
}

function correo_en_uso(PDO $pdo, string $email, int $usuario_id = 0): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM usuarios WHERE email = ? AND id <> ?");
    $stmt->execute([$email, $usuario_id]);
    return (bool)$stmt->fetchColumn();
}

function error_en_clave_nueva(string $nueva, string $repetida): ?string
{
    return match (true) {
        strlen($nueva) < CLAVE_MINIMO => 'La contraseña debe tener al menos ' . CLAVE_MINIMO . ' caracteres.',
        $nueva !== $repetida => 'Las contraseñas no coinciden.',
        default => null,
    };
}

// Guarda la contraseña y anula los enlaces de recuperación pendientes. Devuelve la nueva versión cifrada.
function guardar_clave(PDO $pdo, int $usuario_id, string $nueva): string
{
    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $usuario_id]);
    $pdo->prepare("DELETE FROM recuperaciones WHERE usuario_id = ?")->execute([$usuario_id]);
    return $hash;
}

// Comprueba la contraseña actual antes de un cambio. Tras varios fallos, bloquea los cambios unos minutos.
function error_en_clave_actual(string $clave, string $hash): ?string
{
    if (time() < ($_SESSION['clave_bloqueo'] ?? 0)) {
        return 'Demasiados intentos. Espera ' . ceil(($_SESSION['clave_bloqueo'] - time()) / 60) . ' min para volver a probar.';
    }
    if ($clave === '') {
        return 'Escribe tu contraseña actual para confirmar el cambio.';
    }
    if (password_verify($clave, $hash)) {
        unset($_SESSION['clave_fallos'], $_SESSION['clave_bloqueo']);
        return null;
    }
    $_SESSION['clave_fallos'] = ($_SESSION['clave_fallos'] ?? 0) + 1;
    if ($_SESSION['clave_fallos'] >= CLAVE_INTENTOS) {
        unset($_SESSION['clave_fallos']);
        $_SESSION['clave_bloqueo'] = time() + CLAVE_BLOQUEO_SEGUNDOS;
        return 'Demasiados intentos. Espera 5 min para volver a probar.';
    }
    return 'La contraseña actual es incorrecta.';
}
