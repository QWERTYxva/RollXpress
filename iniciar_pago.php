<?php
// iniciar_pago.php - Crea la transacción en Webpay Plus y envía al cliente a pagar

require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'webpay.php';
require_once 'carrito.php';
require_once 'horario.php';

function volver_al_checkout(string $error): void
{
    header('Location: checkout.php?error=' . $error);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit();
}

$usuario_id = $_SESSION['user_id'];

// Se guarda lo escrito, por si hay que volver al checkout
$notas = mb_substr(trim(is_string($_POST['notas'] ?? null) ? str_replace("\r\n", "\n", $_POST['notas']) : ''), 0, 300);
$_SESSION['notas_pedido'] = $notas;

if (!estado_tienda($pdo)[0]) {
    volver_al_checkout('cerrado');
}

// 1. El total se calcula siempre desde la base de datos, nunca con datos del navegador.
$items = carrito_items($pdo, $usuario_id);
$subtotal = carrito_total($items);
if ($subtotal <= 0) {
    header('Location: menu.php');
    exit();
}
if (array_filter(array_column($items, 'agotado'))) {
    volver_al_checkout('agotado');
}
$detalles = array_map(fn($item) => array_intersect_key($item, ['nombre' => 1, 'cantidad' => 1, 'descripcion' => 1]), $items);

// 2. Si el carrito cambió desde que se mostró el checkout, el cliente debe ver el nuevo total.
if ((int)($_POST['total_mostrado'] ?? 0) !== $subtotal) {
    volver_al_checkout('carrito_cambio');
}

// 3. Sin dirección no se puede entregar: se revisa antes de cobrar.
$stmt = $pdo->prepare("SELECT direccion FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$direccion = trim((string)$stmt->fetchColumn());
if ($direccion === '') {
    volver_al_checkout('sin_direccion');
}

// 4. Comuna y envío: llegan como "id:costo". Si el costo cambió, el cliente debe verlo antes de pagar.
[$comuna_id, $costo_visto] = explode(':', is_string($_POST['comuna'] ?? null) ? $_POST['comuna'] : '') + ['', ''];
$stmt = $pdo->prepare("SELECT * FROM comunas WHERE id = ?");
$stmt->execute([(int)$comuna_id]);
$comuna = $stmt->fetch();
if (!$comuna || (string)$comuna['costo_envio'] !== $costo_visto) {
    volver_al_checkout('comuna');
}
$pdo->prepare("UPDATE usuarios SET comuna_id = ? WHERE id = ?")->execute([$comuna['id'], $usuario_id]);
if (!str_ends_with(mb_strtolower($direccion), mb_strtolower($comuna['nombre']))) {
    $direccion .= ', ' . $comuna['nombre'];
}
$total = $subtotal + $comuna['costo_envio'];

try {
    // Transbank acepta 26 caracteres como máximo en la orden de compra.
    $orden_compra = 'RX' . $usuario_id . '-' . bin2hex(random_bytes(6));
    $respuesta = webpay_transaccion()->create($orden_compra, $orden_compra, (int)$total, webpay_url_retorno());

    // 5. Guardamos lo que se está pagando. Aunque el carrito cambie después, el pedido será este.
    $stmt = $pdo->prepare(
        "INSERT INTO pagos_webpay (usuario_id, orden_compra, token, monto, detalles, carrito_ids, direccion_entrega, costo_envio, notas)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $usuario_id,
        $orden_compra,
        $respuesta->getToken(),
        (int)$total,
        json_encode($detalles, JSON_UNESCAPED_UNICODE),
        json_encode(array_column($items, 'id')),
        $direccion,
        $comuna['costo_envio'],
        $notas,
    ]);
} catch (Throwable $e) {
    error_log('Webpay, error al iniciar el pago: ' . $e->getMessage());
    volver_al_checkout('webpay');
}

// 6. Transbank pide enviar el token por POST: la página se envía sola, con un botón por si falla JavaScript.
header('Cache-Control: no-store');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conectando con Webpay - RollXpress</title>
    <style>body { background: #14301f; color: #fff; font-family: sans-serif; text-align: center; padding-top: 20vh; }</style>
</head>
<body>
    <p>Te estamos llevando a Webpay...</p>
    <form id="webpay" action="<?php echo htmlspecialchars($respuesta->getUrl()); ?>" method="POST">
        <input type="hidden" name="token_ws" value="<?php echo htmlspecialchars($respuesta->getToken()); ?>">
        <noscript><button type="submit">Continuar a Webpay</button></noscript>
    </form>
    <script>document.getElementById('webpay').submit();</script>
</body>
</html>
