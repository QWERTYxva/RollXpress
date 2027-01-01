<?php
// admin/sesion.php - Sesión propia del panel, independiente de la de los clientes.
// Usa otra cookie, limitada a la carpeta del panel: entrar o salir de una no afecta a la otra.

const ADMIN_HORAS_INACTIVIDAD = 12;
const ESTADOS_PEDIDO = ['Recibido', 'En preparación', 'En reparto', 'Completado', 'Cancelado'];
const ESTADOS_ACTIVOS = ['Recibido', 'En preparación', 'En reparto'];
const SIGUIENTE_ESTADO = [ // estado actual => [estado siguiente, texto del botón]
    'Recibido' => ['En preparación', 'Empezar a preparar'],
    'En preparación' => ['En reparto', 'Enviar a reparto'],
    'En reparto' => ['Completado', 'Marcar entregado'],
];
const TIPOS_INGREDIENTE = ['proteina' => 'Proteína', 'vegetal' => 'Vegetal', 'topping' => 'Topping'];

ini_set('session.use_strict_mode', '1');
session_name('rollxpress_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

function e($texto): string
{
    return htmlspecialchars((string)$texto);
}

function pesos($monto): string
{
    return '$' . number_format((float)$monto, 0, ',', '.');
}

// Deja un aviso para la próxima página que se abra (lo muestra header.php)
function avisar(string $texto, string $tipo = 'ok'): void
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

// Protege los formularios: solo se aceptan los enviados desde el propio panel.
function csrf_campo(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function exigir_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método no permitido.');
    }
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']) || empty($_SESSION['csrf'])) {
        http_response_code(403);
        exit('El formulario caducó. Vuelve atrás, recarga la página e inténtalo de nuevo.');
    }
}

// Devuelve el administrador conectado, o null si no hay sesión válida.
// Al cambiar la contraseña, las sesiones abiertas con la anterior dejan de valer.
function admin_actual(PDO $pdo): ?array
{
    if (empty($_SESSION['admin_id']) || time() - ($_SESSION['actividad'] ?? 0) > ADMIN_HORAS_INACTIVIDAD * 3600) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT * FROM administradores WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    $admin = $stmt->fetch();
    if (!$admin || !hash_equals(hash('sha256', $admin['password']), $_SESSION['huella'] ?? '')) {
        return null;
    }
    return $admin;
}

function abrir_sesion_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION = [
        'admin_id' => $admin['id'],
        'huella' => hash('sha256', $admin['password']),
        'actividad' => time(),
    ];
}
