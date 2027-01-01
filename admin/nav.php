<?php
$seccion = basename($_SERVER['SCRIPT_NAME'], '.php');
$por_atender = $pdo->prepare('SELECT COUNT(*) FROM pedidos WHERE estado IN (?, ?, ?)');
$por_atender->execute(ESTADOS_ACTIVOS);
$por_atender = (int)$por_atender->fetchColumn();
require_once __DIR__ . '/../horario.php';
$enlaces = [
    ['index.php', 'fa-receipt', 'Pedidos', ['index', 'pedido']],
    ['productos.php', 'fa-clipboard-list', 'Productos', ['productos', 'crear_producto', 'editar_producto']],
    ['ingredientes.php', 'fa-pepper-hot', 'Ingredientes', ['ingredientes', 'crear_ingrediente', 'editar_ingrediente']],
    ['usuarios.php', 'fa-users', 'Clientes', ['usuarios']],
    ['tienda.php', 'fa-store', 'Tienda', ['tienda']],
];
?>
<nav class="admin-nav">
    <div class="admin-nav-header">
        <a href="../index.php" class="logo-link" target="_blank" title="Ver la tienda">
            <?php include __DIR__ . '/../logo.php'; ?>
        </a>
    </div>
    <ul class="admin-nav-links">
        <?php foreach ($enlaces as [$url, $icono, $texto, $paginas]): ?>
        <li><a href="<?php echo $url; ?>"<?php if (in_array($seccion, $paginas, true)) echo ' class="active" aria-current="page"'; ?>><i class="fas <?php echo $icono; ?>"></i> <?php echo $texto; ?><?php if ($url === 'index.php' && $por_atender): ?> <span class="contador" aria-label="<?php echo $por_atender; ?> por atender"><?php echo $por_atender; ?></span><?php endif; ?><?php if ($url === 'tienda.php'): ?> <span class="contador"><?php echo estado_tienda($pdo)[0] ? 'Abierta' : 'Cerrada'; ?></span><?php endif; ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="admin-nav-footer">
        <a href="cuenta.php"<?php if ($seccion === 'cuenta') echo ' class="active" aria-current="page"'; ?>><i class="fas fa-user-circle"></i> Mi cuenta</a>
        <form method="POST" action="logout.php">
            <?php echo csrf_campo(); ?>
            <button type="submit"><i class="fas fa-sign-out-alt"></i> Cerrar sesión</button>
        </form>
    </div>
</nav>
