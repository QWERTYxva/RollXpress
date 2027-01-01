<?php
// confirmar_pago.php - Webpay devuelve aquí al cliente después de pagar, anular o agotar el tiempo

require_once 'db.php';
require_once 'webpay.php';

function terminar(string $destino): void
{
    header('Location: ' . $destino);
    exit();
}

$datos = $_POST + $_GET;
$token = $datos['token_ws'] ?? '';

// 1. Con TBK_TOKEN (anulado o error) o sin token_ws (tiempo agotado) no hubo pago.
if (!is_string($token) || $token === '' || isset($datos['TBK_TOKEN'])) {
    if (is_string($datos['TBK_TOKEN'] ?? null)) {
        $pdo->prepare("UPDATE pagos_webpay SET estado = 'anulado' WHERE token = ? AND estado = 'iniciado'")->execute([$datos['TBK_TOKEN']]);
    }
    terminar('checkout.php?error=anulado');
}

$stmt = $pdo->prepare("SELECT * FROM pagos_webpay WHERE token = ?");
$stmt->execute([$token]);
$pago = $stmt->fetch();
if (!$pago) {
    terminar('checkout.php?error=webpay');
}
if ($pago['estado'] === 'pagado') {
    terminar('pedidos.php?pago=exitoso'); // El cliente recargó la página
}

// 2. Confirmamos el pago con Transbank. Si ya estaba confirmado, commit falla y consultamos su estado.
try {
    $transaccion = webpay_transaccion();
    try {
        $respuesta = $transaccion->commit($token);
    } catch (Throwable $e) {
        error_log('Webpay, commit falló para ' . $pago['orden_compra'] . ': ' . $e->getMessage());
        $respuesta = $transaccion->status($token);
        if ($respuesta->getStatus() === 'INITIALIZED') {
            throw new RuntimeException('El pago sigue sin confirmar.');
        }
    }
} catch (Throwable $e) {
    error_log('Webpay, sin respuesta para ' . $pago['orden_compra'] . ': ' . $e->getMessage());
    http_response_code(503);
    exit('No pudimos confirmar tu pago con Webpay. Recarga esta página para intentarlo de nuevo.');
}

$coincide = $respuesta->getBuyOrder() === $pago['orden_compra'] && (int)$respuesta->getAmount() === (int)$pago['monto'];
if (!$respuesta->isApproved() || !$coincide) {
    if ($respuesta->isApproved()) {
        error_log('Webpay, ALERTA: el pago no coincide con la orden ' . $pago['orden_compra']);
    }
    $pdo->prepare("UPDATE pagos_webpay SET estado = 'rechazado' WHERE id = ? AND estado <> 'pagado'")->execute([$pago['id']]);
    terminar('checkout.php?error=rechazado');
}

// 3. Pago aprobado: creamos el pedido una sola vez, aunque lleguen dos confirmaciones a la vez.
$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT estado FROM pagos_webpay WHERE id = ? FOR UPDATE");
    $stmt->execute([$pago['id']]);

    if ($stmt->fetchColumn() !== 'pagado') {
        $stmt = $pdo->prepare(
            "INSERT INTO pedidos (usuario_id, detalles_del_pedido, total, direccion_entrega, costo_envio, notas, estado, transaccion_id)
             VALUES (?, ?, ?, ?, ?, ?, 'Recibido', ?)"
        );
        $stmt->execute([$pago['usuario_id'], $pago['detalles'], $pago['monto'], $pago['direccion_entrega'], $pago['costo_envio'], $pago['notas'], $pago['orden_compra']]);

        $pdo->prepare("UPDATE pagos_webpay SET estado = 'pagado', pedido_id = ? WHERE id = ?")
            ->execute([$pdo->lastInsertId(), $pago['id']]);

        // Quitamos solo lo que se pagó; lo añadido después sigue en el carrito.
        $ids = json_decode($pago['carrito_ids'], true);
        $marcas = implode(',', array_fill(0, count($ids), '?'));
        $pdo->prepare("DELETE FROM carrito_items WHERE usuario_id = ? AND id IN ($marcas)")
            ->execute([$pago['usuario_id'], ...$ids]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    error_log('Webpay, pago APROBADO sin pedido guardado, orden ' . $pago['orden_compra'] . ': ' . $e->getMessage());
    http_response_code(500);
    exit('Tu pago fue aprobado, pero no pudimos guardar el pedido. Recarga esta página. Si sigue igual, contáctanos con esta orden: ' . htmlspecialchars($pago['orden_compra']));
}

terminar('pedidos.php?pago=exitoso');
