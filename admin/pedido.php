<?php
// admin/pedido.php - Detalle de un pedido y cambio de estado
require_once 'seguridad.php';

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $nuevo = $_POST['estado'] ?? '';
    if (in_array($nuevo, ESTADOS_PEDIDO, true)) {
        // Solo cambia si sigue en el estado que se veía en pantalla: evita avanzarlo dos veces desde dos equipos
        $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ? AND estado = ?");
        $stmt->execute([$nuevo, $id, (string)($_POST['desde'] ?? '')]);
        if ($stmt->rowCount()) {
            avisar("Pedido #$id: $nuevo.");
        } else {
            avisar("El pedido #$id ya había cambiado. Revisa su estado antes de seguir.", 'error');
        }
    }
    $ver = $_POST['ver'] ?? null;
    header('Location: ' . (is_string($ver) ? 'index.php?ver=' . urlencode($ver) : "pedido.php?id=$id"));
    exit();
}

$stmt = $pdo->prepare(
    "SELECT p.*, u.nombre AS nombre_usuario, u.email, u.telefono
     FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id WHERE p.id = ?"
);
$stmt->execute([$id]);
$pedido = $stmt->fetch();
if (!$pedido) {
    header('Location: index.php');
    exit();
}
$detalles = json_decode($pedido['detalles_del_pedido'], true) ?: [];

$page_title = "Pedido #$id";
include 'header.php';
?>

<div class="admin-page-header">
    <h1>Pedido #<?php echo $id; ?></h1>
    <a href="index.php" class="btn-cancel">Volver a pedidos</a>
</div>

<div class="form-container">
    <h2>Estado del pedido</h2>
    <form method="POST" action="pedido.php?id=<?php echo $id; ?>">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="desde" value="<?php echo e($pedido['estado']); ?>">
        <div class="estados">
            <?php foreach (ESTADOS_PEDIDO as $estado): ?>
            <button type="submit" name="estado" value="<?php echo e($estado); ?>"<?php
                if ($estado === $pedido['estado']) echo ' disabled aria-current="true" data-estado="' . e($estado) . '"';
                elseif ($estado === 'Cancelado') echo ' onclick="return confirm(\'¿Cancelar este pedido? El dinero no se devuelve solo.\');"';
            ?>><?php echo e($estado); ?></button>
            <?php endforeach; ?>
        </div>
        <p class="ayuda">Toca un estado para cambiarlo. Cancelar no devuelve el dinero: la devolución se hace en el portal de Transbank.</p>
    </form>

    <h2>Qué preparar</h2>
    <ul class="pedido-detalle">
        <?php foreach ($detalles as $item): ?>
        <li>
            <strong><?php echo (int)$item['cantidad']; ?>x <?php echo e($item['nombre']); ?></strong>
            <?php if (!empty($item['descripcion'])): ?><br><?php echo e($item['descripcion']); ?><?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($pedido['notas'] !== ''): ?><p class="pedido-notas"><strong>Indicaciones:</strong> <?php echo nl2br(e($pedido['notas'])); ?></p><?php endif; ?>

    <h2>Entrega</h2>
    <p>
        <?php echo e($pedido['nombre_usuario']); ?><br>
        <?php echo e($pedido['direccion_entrega']); ?><br>
        <?php if ($pedido['telefono'] !== ''): ?><a href="tel:<?php echo e($pedido['telefono']); ?>"><?php echo e($pedido['telefono']); ?></a><br><?php endif; ?>
        <a href="mailto:<?php echo e($pedido['email']); ?>"><?php echo e($pedido['email']); ?></a>
    </p>

    <h2>Pago</h2>
    <p>
        <?php echo pesos($pedido['total']); ?> · <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?><br>
        Envío: <?php echo $pedido['costo_envio'] ? pesos($pedido['costo_envio']) . ' (incluido en el total)' : 'gratis'; ?><br>
        Orden Webpay: <?php echo e($pedido['transaccion_id'] ?: 'sin registro'); ?>
    </p>
</div>

<?php include 'footer.php'; ?>
