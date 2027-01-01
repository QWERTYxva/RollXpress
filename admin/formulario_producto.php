<?php
// Lo incluyen crear_producto.php, editar_producto.php y guardar_producto.php (si hay un error)
require_once 'seguridad.php';
if (!isset($producto)) {
    header('Location: productos.php');
    exit();
}
require_once '../imagenes.php';
$categorias = $pdo->query("SELECT DISTINCT categoria FROM productos WHERE categoria <> '' ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
include 'header.php';
?>

<div class="admin-page-header">
    <h1><?php echo e($page_title); ?></h1>
</div>

<div class="form-container">
    <?php if (!empty($error)): ?><p class="error-message" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <form action="guardar_producto.php" method="post" enctype="multipart/form-data">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="id" value="<?php echo e($producto['id']); ?>">

        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" value="<?php echo e($producto['nombre']); ?>" required>
        </div>
        <div class="form-group">
            <label for="descripcion">Descripción</label>
            <textarea name="descripcion" id="descripcion" rows="4"><?php echo e($producto['descripcion']); ?></textarea>
        </div>
        <div class="form-group">
            <label for="precio">Precio</label>
            <input type="number" name="precio" id="precio" min="1" step="1" value="<?php echo e($producto['precio']); ?>" required>
        </div>
        <div class="form-group">
            <label for="categoria">Categoría</label>
            <input type="text" name="categoria" id="categoria" list="categorias" maxlength="50" value="<?php echo e($producto['categoria']); ?>" required>
            <datalist id="categorias">
                <?php foreach ($categorias as $categoria): ?><option value="<?php echo e($categoria); ?>"></option><?php endforeach; ?>
            </datalist>
            <p class="ayuda">Elige una existente o escribe una nueva. Cada categoría aparece como filtro en el menú.</p>
        </div>
        <div class="form-group">
            <label for="foto">Foto (JPG, PNG o WebP, máximo 2 MB)</label>
            <?php if ($producto['id']): ?>
            <img src="../<?php echo e(imagen_producto($producto['imagen'])); ?>" alt="Foto actual" class="foto-actual">
            <?php endif; ?>
            <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="form-group-checkbox">
            <input type="checkbox" name="popular" id="popular" value="1" <?php if ($producto['popular']) echo 'checked'; ?>>
            <label for="popular">Marcar como Popular</label>
        </div>
        <div class="form-group-checkbox">
            <input type="checkbox" name="destacado" id="destacado" value="1" <?php if ($producto['destacado']) echo 'checked'; ?>>
            <label for="destacado">Marcar como Destacado (aparece en la página de inicio)</label>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn-submit">Guardar Producto</button>
            <a href="productos.php" class="btn-cancel">Cancelar</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>
