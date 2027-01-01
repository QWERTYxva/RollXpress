<?php
$seccion = basename($_SERVER['SCRIPT_NAME'], '.php');
$enlaces = [
    ['index.php', 'fa-receipt', 'Pedidos', ['index', 'pedido']],
    ['productos.php', 'fa-clipboard-list', 'Productos', ['productos', 'crear_producto', 'editar_producto']],
    ['ingredientes.php', 'fa-pepper-hot', 'Ingredientes', ['ingredientes', 'crear_ingrediente', 'editar_ingrediente']],
    ['usuarios.php', 'fa-users', 'Clientes', ['usuarios']],
];
?>
<nav class="admin-nav">
    <div class="admin-nav-header">
        <a href="../index.php" class="logo-link" target="_blank" title="Ver sitio público">
            <img src="../img/logo.svg" alt="RollXpress">
        </a>
    </div>
    <ul class="admin-nav-links">
        <?php foreach ($enlaces as [$url, $icono, $texto, $paginas]): ?>
        <li><a href="<?php echo $url; ?>"<?php if (in_array($seccion, $paginas, true)) echo ' class="active" aria-current="page"'; ?>><i class="fas <?php echo $icono; ?>"></i> <?php echo $texto; ?></a></li>
        <?php endforeach; ?>
    </ul>
    <div class="admin-nav-footer">
        <a href="cuenta.php"><i class="fas fa-user-circle"></i>&nbsp; Mi Cuenta</a>
        <form method="POST" action="logout.php">
            <?php echo csrf_campo(); ?>
            <button type="submit"><i class="fas fa-sign-out-alt"></i>&nbsp; Cerrar Sesión</button>
        </form>
    </div>
</nav>
