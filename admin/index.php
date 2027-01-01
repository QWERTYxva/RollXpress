<?php
// admin/index.php - Pedidos: qué preparar y a dónde va, con un botón para pasar cada uno al paso siguiente
require_once 'seguridad.php';

$vistas = [
    'activos' => ['Por atender', ESTADOS_ACTIVOS],
    'completados' => ['Completados', ['Completado']],
    'cancelados' => ['Cancelados', ['Cancelado']],
    'todos' => ['Todos', ESTADOS_PEDIDO],
];
$ver = is_string($_GET['ver'] ?? null) && isset($vistas[$_GET['ver']]) ? $_GET['ver'] : 'activos';
$estados = $vistas[$ver][1];
$cantidades = $pdo->query("SELECT estado, COUNT(*) FROM pedidos GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);

// Por atender: el más antiguo primero. En las demás vistas: el más nuevo primero.
$orden = $ver === 'activos' ? 'ASC' : 'DESC';
$stmt = $pdo->prepare(
    "SELECT p.*, DATE(p.fecha_pedido) = CURDATE() AS es_hoy, u.nombre AS nombre_usuario, u.telefono
     FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id
     WHERE p.estado IN (" . implode(',', array_fill(0, count($estados), '?')) . ") ORDER BY p.id $orden"
);
$stmt->execute($estados);
$pedidos = $stmt->fetchAll();
$ultimo_pedido = (int)$pdo->query("SELECT COALESCE(MAX(id), 0) FROM pedidos")->fetchColumn();

$page_title = 'Pedidos';
include 'header.php';
?>

<div class="admin-page-header">
    <h1>Pedidos</h1>
</div>

<a href="index.php" id="aviso-pedidos" class="aviso-pedidos" role="status" data-ultimo-pedido="<?php echo $ultimo_pedido; ?>" hidden></a>

<div class="barra">
    <nav class="filtros" aria-label="Filtrar pedidos">
        <?php foreach ($vistas as $clave => [$texto, $incluye]): ?>
        <a href="index.php?ver=<?php echo $clave; ?>"<?php if ($clave === $ver) echo ' class="active" aria-current="true"'; ?>><?php echo $texto; ?> (<?php echo array_sum(array_intersect_key($cantidades, array_flip($incluye))); ?>)</a>
        <?php endforeach; ?>
    </nav>
    <?php if ($pedidos): ?><input type="search" class="buscador" data-buscar=".pedido" placeholder="Buscar cliente, número o dirección" aria-label="Buscar pedidos"><?php endif; ?>
</div>

<?php if (!$pedidos): ?>
<p class="vacio"><?php echo $ver === 'activos' ? 'No hay pedidos por atender. Cuando llegue uno, te avisamos aquí.' : 'No hay pedidos en esta lista.'; ?></p>
<?php endif; ?>

<div class="pedidos">
    <?php foreach ($pedidos as $pedido): $siguiente = SIGUIENTE_ESTADO[$pedido['estado']] ?? null; ?>
    <article class="pedido">
        <header>
            <h2><a href="pedido.php?id=<?php echo $pedido['id']; ?>">Pedido #<?php echo $pedido['id']; ?></a></h2>
            <span class="status-badge" data-estado="<?php echo e($pedido['estado']); ?>"><?php echo e($pedido['estado']); ?></span>
        </header>
        <p class="ayuda"><?php echo $pedido['es_hoy'] ? 'Hoy, ' . date('H:i', strtotime($pedido['fecha_pedido'])) : date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></p>
        <ul class="pedido-detalle">
            <?php foreach (json_decode($pedido['detalles_del_pedido'], true) ?: [] as $item): ?>
            <li><strong><?php echo (int)$item['cantidad']; ?>x <?php echo e($item['nombre']); ?></strong><?php if (!empty($item['descripcion'])): ?><br><?php echo e($item['descripcion']); ?><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($pedido['notas'] !== ''): ?><p class="pedido-notas"><strong>Indicaciones:</strong> <?php echo nl2br(e($pedido['notas'])); ?></p><?php endif; ?>
        <p class="pedido-entrega">
            <?php echo e($pedido['nombre_usuario']); ?><br>
            <?php echo e($pedido['direccion_entrega']); ?>
            <?php if ($pedido['telefono'] !== ''): ?><br><a href="tel:<?php echo e($pedido['telefono']); ?>"><?php echo e($pedido['telefono']); ?></a><?php endif; ?>
        </p>
        <footer>
            <strong><?php echo pesos($pedido['total']); ?></strong>
            <a href="pedido.php?id=<?php echo $pedido['id']; ?>" class="action-btn edit" aria-label="Ver el pedido <?php echo $pedido['id']; ?>">Ver</a>
            <?php if ($siguiente): ?>
            <form method="POST" action="pedido.php?id=<?php echo $pedido['id']; ?>">
                <?php echo csrf_campo(); ?>
                <input type="hidden" name="desde" value="<?php echo e($pedido['estado']); ?>">
                <input type="hidden" name="ver" value="<?php echo $ver; ?>">
                <button type="submit" name="estado" value="<?php echo e($siguiente[0]); ?>" class="btn-submit"><?php echo $siguiente[1]; ?></button>
            </form>
            <?php endif; ?>
        </footer>
    </article>
    <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
