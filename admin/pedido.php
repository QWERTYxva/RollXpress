<?php
// admin/pedido.php - Detalle de un pedido y cambio de estado
require_once 'seguridad.php';

$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    if (in_array($_POST['estado'] ?? '', ESTADOS_PEDIDO, true)) {
        $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?")->execute([$_POST['estado'], $id]);
    }
    header("Location: pedido.php?id=$id&ok=1");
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

<?php if (isset($_GET['ok'])): ?><p class="ok-message" role="status">Estado actualizado.</p><?php endif; ?>

<div class="form-container">
    <h2>Qué preparar</h2>
    <ul class="pedido-detalle">
        <?php foreach ($detalles as $item): ?>
        <li>
            <strong><?php echo (int)$item['cantidad']; ?>x <?php echo e($item['nombre']); ?></strong>
            <?php if (!empty($item['descripcion'])): ?><br><?php echo e($item['descripcion']); ?><?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>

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
        Orden Webpay: <?php echo e($pedido['transaccion_id'] ?: 'sin registro'); ?>
    </p>

    <form method="POST" action="pedido.php?id=<?php echo $id; ?>">
        <?php echo csrf_campo(); ?>
        <div class="form-group">
            <label for="estado">Estado del pedido</label>
            <select name="estado" id="estado">
                <?php foreach (ESTADOS_PEDIDO as $estado): ?>
                <option<?php if ($estado === $pedido['estado']) echo ' selected'; ?>><?php echo e($estado); ?></option>
                <?php endforeach; ?>
            </select>
            <p class="ayuda">Cancelar un pedido aquí no devuelve el dinero: la devolución se hace en el portal de Transbank.</p>
        </div>
        <div class="form-actions"><button type="submit" class="btn-submit">Guardar estado</button></div>
    </form>
</div>

<?php include 'footer.php'; ?>
