<?php
// admin/index.php - Gestión de Pedidos
require_once 'seguridad.php';

$filtro = $_GET['estado'] ?? '';
$sql = "SELECT p.*, u.nombre AS nombre_usuario FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id";
if (in_array($filtro, ESTADOS_PEDIDO, true)) {
    $stmt = $pdo->prepare("$sql WHERE p.estado = ? ORDER BY p.id DESC");
    $stmt->execute([$filtro]);
} else {
    $filtro = '';
    $stmt = $pdo->query("$sql ORDER BY p.id DESC");
}
$pedidos = $stmt->fetchAll();
$ultimo_pedido = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM pedidos")->fetchColumn();

$page_title = 'Pedidos';
include 'header.php';
?>

<div class="admin-page-header">
    <h1>Gestión de Pedidos</h1>
    <form method="GET" action="index.php">
        <label for="filtro-estado">Mostrar</label>
        <select name="estado" id="filtro-estado" onchange="this.form.submit()">
            <option value="">Todos</option>
            <?php foreach (ESTADOS_PEDIDO as $estado): ?>
            <option<?php if ($estado === $filtro) echo ' selected'; ?>><?php echo e($estado); ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<a href="index.php" id="aviso-pedidos" class="aviso-pedidos" role="status" data-ultimo-pedido="<?php echo $ultimo_pedido; ?>" hidden></a>

<div class="table-container">
    <table>
        <thead>
            <tr><th>Pedido</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th>Acciones</th></tr>
        </thead>
        <tbody>
            <?php if (!$pedidos): ?>
            <tr><td colspan="6" style="text-align:center;">No hay pedidos para mostrar.</td></tr>
            <?php endif; ?>
            <?php foreach ($pedidos as $pedido): ?>
            <tr>
                <td>#<?php echo $pedido['id']; ?></td>
                <td><?php echo e($pedido['nombre_usuario']); ?></td>
                <td><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></td>
                <td><?php echo pesos($pedido['total']); ?></td>
                <td><?php echo e($pedido['estado']); ?></td>
                <td><a href="pedido.php?id=<?php echo $pedido['id']; ?>" class="action-btn edit">Ver y gestionar</a></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>
