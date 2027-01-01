<?php
// admin/productos.php - VERSIÓN ESTRUCTURALMENTE CORRECTA
require_once '../imagenes.php';
$page_title = 'Productos';
include 'header.php'; // Incluye seguridad, conexión a DB y el header del admin

// Hacemos una consulta para obtener todos los productos
$stmt = $pdo->query("SELECT * FROM productos ORDER BY id DESC");
$productos = $stmt->fetchAll();
?>

<div class="admin-page-header">
    <h1>Productos</h1>
    <a href="crear_producto.php" class="btn-add"><i class="fas fa-plus"></i> Añadir producto</a>
</div>

<div class="barra">
    <input type="search" class="buscador" data-buscar="tbody tr" placeholder="Buscar por nombre o categoría" aria-label="Buscar productos">
</div>

<p class="vacio">¿Se acabó algo? Apaga "Disponible" y nadie podrá pedirlo hasta que lo enciendas.</p>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Precio</th>
                <th>Categoría</th>
                <th>Disponible</th>
                <th>Destacado</th>
                <th>Popular</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $producto): ?>
            <tr>
                <td><a href="editar_producto.php?id=<?php echo $producto['id']; ?>" class="fila-nombre"><img src="../<?php echo e(imagen_producto($producto['imagen'])); ?>" alt="" loading="lazy"><?php echo e($producto['nombre']); ?></a></td>
                <td><?php echo pesos($producto['precio']); ?></td>
                <td><?php echo htmlspecialchars($producto['categoria']); ?></td>
                <td>
                    <form method="POST" action="marcar.php" class="form-marcar">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="tabla" value="productos">
                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                        <input type="hidden" name="campo" value="disponible">
                        <input type="hidden" name="valor" value="<?php echo $producto['disponible'] ? 0 : 1; ?>">
                        <button type="submit" class="interruptor" role="switch" aria-checked="<?php echo $producto['disponible'] ? 'true' : 'false'; ?>" aria-label="Disponible: <?php echo e($producto['nombre']); ?>"></button>
                    </form>
                </td>
                <td>
                    <form method="POST" action="marcar.php" class="form-marcar">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="tabla" value="productos">
                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                        <input type="hidden" name="campo" value="destacado">
                        <input type="hidden" name="valor" value="<?php echo $producto['destacado'] ? 0 : 1; ?>">
                        <button type="submit" class="interruptor" role="switch" aria-checked="<?php echo $producto['destacado'] ? 'true' : 'false'; ?>" aria-label="Destacado: <?php echo e($producto['nombre']); ?>"></button>
                    </form>
                </td>
                <td>
                    <form method="POST" action="marcar.php" class="form-marcar">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="tabla" value="productos">
                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                        <input type="hidden" name="campo" value="popular">
                        <input type="hidden" name="valor" value="<?php echo $producto['popular'] ? 0 : 1; ?>">
                        <button type="submit" class="interruptor" role="switch" aria-checked="<?php echo $producto['popular'] ? 'true' : 'false'; ?>" aria-label="Popular: <?php echo e($producto['nombre']); ?>"></button>
                    </form>
                </td>
                <td class="actions-cell">
                    <a href="editar_producto.php?id=<?php echo $producto['id']; ?>" class="action-btn edit"><i class="fas fa-pencil-alt"></i> Editar</a>
                    <form method="POST" action="eliminar_producto.php" class="form-eliminar" onsubmit="return confirm('¿Eliminar este producto? No se puede deshacer.');">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="id" value="<?php echo $producto['id']; ?>">
                        <button type="submit" class="action-btn delete"><i class="fas fa-trash-alt"></i> Eliminar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>