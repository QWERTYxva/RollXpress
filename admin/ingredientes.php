<?php
// admin/ingredientes.php
$page_title = 'Ingredientes';
include 'header.php';

// Obtenemos todos los ingredientes ordenados por tipo
$stmt = $pdo->query("SELECT * FROM ingredientes ORDER BY tipo, nombre");
$ingredientes = $stmt->fetchAll();
?>

<div class="admin-page-header">
    <h1>Ingredientes</h1>
    <a href="crear_ingrediente.php" class="btn-add"><i class="fas fa-plus"></i> Añadir ingrediente</a>
</div>

<div class="barra">
    <input type="search" class="buscador" data-buscar="tbody tr" placeholder="Buscar por nombre o tipo" aria-label="Buscar ingredientes">
</div>

<div class="table-container">
    <table>
        <thead>
            <tr>
                <th>Ingrediente</th>
                <th>Tipo</th>
                <th>Precio adicional</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($ingredientes as $ingrediente): ?>
            <tr>
                <td><a href="editar_ingrediente.php?id=<?php echo $ingrediente['id']; ?>" class="fila-nombre"><?php echo e($ingrediente['nombre']); ?></a></td>
                <td><?php echo e(TIPOS_INGREDIENTE[$ingrediente['tipo']] ?? $ingrediente['tipo']); ?></td>
                <td><?php echo pesos($ingrediente['precio_adicional']); ?></td>
                <td class="actions-cell">
                    <a href="editar_ingrediente.php?id=<?php echo $ingrediente['id']; ?>" class="action-btn edit"><i class="fas fa-pencil-alt"></i> Editar</a>
                    <form method="POST" action="eliminar_ingrediente.php" class="form-eliminar" onsubmit="return confirm('¿Eliminar este ingrediente? No se puede deshacer.');">
                        <?php echo csrf_campo(); ?>
                        <input type="hidden" name="id" value="<?php echo $ingrediente['id']; ?>">
                        <button type="submit" class="action-btn delete"><i class="fas fa-trash-alt"></i> Eliminar</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include 'footer.php'; ?>