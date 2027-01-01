<?php
// admin/cuenta.php - Cambiar la contraseña del administrador conectado
require_once 'seguridad.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $nueva = (string)($_POST['nueva'] ?? '');
    if (!password_verify((string)($_POST['actual'] ?? ''), $admin['password'])) {
        $error = 'La contraseña actual no es correcta.';
    } elseif (strlen($nueva) < 10) {
        $error = 'La contraseña nueva debe tener al menos 10 caracteres.';
    } elseif ($nueva !== ($_POST['repetida'] ?? '')) {
        $error = 'Las contraseñas nuevas no coinciden.';
    } else {
        $admin['password'] = password_hash($nueva, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE administradores SET password = ? WHERE id = ?")->execute([$admin['password'], $admin['id']]);
        abrir_sesion_admin($admin);
        header('Location: cuenta.php?ok=1');
        exit();
    }
}
$page_title = 'Mi cuenta';
include 'header.php';
?>

<div class="admin-page-header">
    <h1>Mi cuenta</h1>
</div>

<div class="form-container">
    <p><strong><?php echo e($admin['nombre']); ?></strong> · <?php echo e($admin['email']); ?></p>
    <?php if ($error): ?><p class="error-message" role="alert"><?php echo e($error); ?></p><?php endif; ?>
    <?php if (isset($_GET['ok']) && !$error): ?><p class="ok-message" role="status">Contraseña cambiada.</p><?php endif; ?>
    <form method="POST" action="cuenta.php">
        <?php echo csrf_campo(); ?>
        <div class="form-group">
            <label for="actual">Contraseña actual</label>
            <input type="password" name="actual" id="actual" autocomplete="current-password" required>
        </div>
        <div class="form-group">
            <label for="nueva">Contraseña nueva (mínimo 10 caracteres)</label>
            <input type="password" name="nueva" id="nueva" autocomplete="new-password" minlength="10" required>
        </div>
        <div class="form-group">
            <label for="repetida">Repite la contraseña nueva</label>
            <input type="password" name="repetida" id="repetida" autocomplete="new-password" minlength="10" required>
        </div>
        <div class="form-actions"><button type="submit" class="btn-submit">Cambiar contraseña</button></div>
    </form>
</div>

<?php include 'footer.php'; ?>
