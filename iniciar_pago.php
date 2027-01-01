<?php
// iniciar_pago.php - Crea la transacción en Webpay Plus y envía al cliente a pagar

require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'webpay.php';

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

// 1. El total se calcula siempre desde la base de datos, nunca con datos del navegador.
$stmt = $pdo->prepare(
    "SELECT ci.id, ci.is_custom, ci.cantidad, ci.custom_nombre, ci.custom_precio, ci.custom_descripcion, p.nombre, p.precio
     FROM carrito_items ci
     LEFT JOIN productos p ON ci.producto_id = p.id
     WHERE ci.usuario_id = ?"
);
$stmt->execute([$usuario_id]);
$items = $stmt->fetchAll();

$total = 0;
$detalles = [];
foreach ($items as $item) {
    $es_personalizado = $item['is_custom'] == 1;
    $total += ($es_personalizado ? $item['custom_precio'] : $item['precio']) * $item['cantidad'];
    $detalles[] = [
        'nombre' => $es_personalizado ? ($item['custom_nombre'] ?: 'Roll Personalizado') : $item['nombre'],
        'cantidad' => $item['cantidad'],
        'descripcion' => $es_personalizado ? $item['custom_descripcion'] : '',
    ];
}
if ($total <= 0) {
    header('Location: menu.php');
    exit();
}

// 2. Si el carrito cambió desde que se mostró el checkout, el cliente debe ver el nuevo total.
if ((int)($_POST['total_mostrado'] ?? 0) !== (int)$total) {
    volver_al_checkout('carrito_cambio');
}

// 3. Sin dirección no se puede entregar: se revisa antes de cobrar.
$stmt = $pdo->prepare("SELECT direccion FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$direccion = trim((string)$stmt->fetchColumn());
if ($direccion === '') {
    volver_al_checkout('sin_direccion');
}

try {
    // Transbank acepta 26 caracteres como máximo en la orden de compra.
    $orden_compra = 'RX' . $usuario_id . '-' . bin2hex(random_bytes(6));
    $respuesta = webpay_transaccion()->create($orden_compra, $orden_compra, (int)$total, webpay_url_retorno());

    // 4. Guardamos lo que se está pagando. Aunque el carrito cambie después, el pedido será este.
    $stmt = $pdo->prepare(
        "INSERT INTO pagos_webpay (usuario_id, orden_compra, token, monto, detalles, carrito_ids, direccion_entrega)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $usuario_id,
        $orden_compra,
        $respuesta->getToken(),
        (int)$total,
        json_encode($detalles, JSON_UNESCAPED_UNICODE),
        json_encode(array_column($items, 'id')),
        $direccion,
    ]);
} catch (Throwable $e) {
    error_log('Webpay, error al iniciar el pago: ' . $e->getMessage());
    volver_al_checkout('webpay');
}

// 5. Transbank pide enviar el token por POST: la página se envía sola, con un botón por si falla JavaScript.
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
