<?php
// Lo incluyen crear_ingrediente.php, editar_ingrediente.php y guardar_ingrediente.php (si hay un error)
require_once 'seguridad.php';
if (!isset($ingrediente)) {
    header('Location: ingredientes.php');
    exit();
}
include 'header.php';
?>

<div class="admin-page-header">
    <h1><?php echo e($page_title); ?></h1>
</div>

<div class="form-container">
    <?php if (!empty($error)): ?><p class="error-message" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <form action="guardar_ingrediente.php" method="post">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="id" value="<?php echo e($ingrediente['id']); ?>">
        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" name="nombre" id="nombre" maxlength="100" value="<?php echo e($ingrediente['nombre']); ?>" required>
        </div>
        <div class="form-group">
            <label for="tipo">Tipo</label>
            <select name="tipo" id="tipo" required>
                <?php foreach (TIPOS_INGREDIENTE as $valor => $texto): ?>
                <option value="<?php echo $valor; ?>"<?php if ($ingrediente['tipo'] === $valor) echo ' selected'; ?>><?php echo $texto; ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="precio">Precio adicional</label>
            <input type="number" name="precio_adicional" id="precio" min="0" step="1" value="<?php echo e($ingrediente['precio_adicional']); ?>" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-submit">Guardar Ingrediente</button>
            <a href="ingredientes.php" class="btn-cancel">Cancelar</a>
        </div>
    </form>
</div>

<?php include 'footer.php'; ?>
