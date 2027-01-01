<?php
// admin/tienda.php - Abrir o cerrar la tienda, y comunas a las que se entrega
require_once 'seguridad.php';
require_once '../horario.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_post();
    $id = (int)($_POST['id'] ?? 0);
    $nombre = trim((string)($_POST['nombre'] ?? ''));
    $costo = filter_var($_POST['costo_envio'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100000]]);
    $manana = (new DateTimeImmutable('tomorrow', new DateTimeZone('America/Santiago')))->format('Y-m-d H:i:s');
    $cambiar_tienda = $pdo->prepare("UPDATE tienda SET forzar = ?, hasta = ? WHERE id = 1");

    switch ($_POST['accion'] ?? '') {
        case 'cerrar_hoy':
            $cambiar_tienda->execute(['cerrada', $manana]);
            avisar('Tienda cerrada por hoy. Mañana vuelve sola a su horario.');
            break;
        case 'cerrar':
            $cambiar_tienda->execute(['cerrada', null]);
            avisar('Tienda cerrada hasta que la vuelvas a abrir.');
            break;
        case 'abrir_hoy':
            $cambiar_tienda->execute(['abierta', $manana]);
            avisar('Tienda abierta hasta la medianoche.');
            break;
        case 'horario':
            $cambiar_tienda->execute(['', null]);
            avisar('La tienda volvió a su horario normal.');
            break;
        case 'guardar_comuna':
            if ($nombre === '' || mb_strlen($nombre) > 60 || $costo === false) {
                avisar('Escribe la comuna y un costo de envío entre $0 y $100.000.', 'error');
                break;
            }
            $repetida = $pdo->prepare("SELECT 1 FROM comunas WHERE nombre = ? AND id <> ?");
            $repetida->execute([$nombre, $id]);
            if ($repetida->fetchColumn()) {
                avisar("$nombre ya está en la lista.", 'error');
                break;
            }
            if ($id) {
                $pdo->prepare("UPDATE comunas SET nombre = ?, costo_envio = ? WHERE id = ?")->execute([$nombre, $costo, $id]);
            } else {
                $pdo->prepare("INSERT INTO comunas (nombre, costo_envio) VALUES (?, ?)")->execute([$nombre, $costo]);
            }
            avisar("Guardado: $nombre.");
            break;
        case 'eliminar_comuna':
            if ((int)$pdo->query("SELECT COUNT(*) FROM comunas")->fetchColumn() <= 1) {
                avisar('Necesitas al menos una comuna. Para dejar de recibir pedidos, cierra la tienda.', 'error');
                break;
            }
            $pdo->prepare("DELETE FROM comunas WHERE id = ?")->execute([$id]);
            avisar('Comuna eliminada.');
            break;
    }
    header('Location: tienda.php');
    exit();
}

[$abierta, $texto_tienda, $manual] = estado_tienda($pdo);
$comunas = $pdo->query("SELECT * FROM comunas ORDER BY nombre")->fetchAll();

$page_title = 'Tienda';
include 'header.php';
?>

<div class="admin-page-header">
    <h1>Tienda</h1>
</div>

<div class="form-container">
    <h2>La tienda está <?php echo $abierta ? 'abierta' : 'cerrada'; ?></h2>
    <p>Tus clientes ven: <strong><?php echo e($texto_tienda); ?></strong>. <?php echo $abierta ? 'Pueden pedir y pagar.' : 'Pueden mirar el menú, pero no pagar.'; ?></p>
    <form method="POST" action="tienda.php" class="estados">
        <?php echo csrf_campo(); ?>
        <?php if ($manual): ?>
        <button type="submit" name="accion" value="horario" class="btn-submit">Volver al horario normal</button>
        <?php elseif (!$abierta): ?>
        <button type="submit" name="accion" value="abrir_hoy" class="btn-submit">Abrir por hoy</button>
        <?php endif; ?>
        <?php if ($abierta): ?>
        <button type="submit" name="accion" value="cerrar_hoy">Cerrar por hoy</button>
        <?php endif; ?>
        <?php if ($abierta || !$manual): ?>
        <button type="submit" name="accion" value="cerrar">Cerrar hasta nuevo aviso</button>
        <?php endif; ?>
    </form>
    <p class="ayuda">Horario normal: martes a domingo, de 13:00 a 22:30. No conoce los feriados: esos días ciérrala aquí.</p>
</div>

<div class="form-container">
    <h2>Comunas de entrega</h2>
    <p>El cliente elige una de estas al pagar. El envío se suma a su total.</p>
    <?php foreach ([...$comunas, ['id' => 0, 'nombre' => '', 'costo_envio' => '']] as $comuna): $n = $comuna['id']; ?>
    <form method="POST" action="tienda.php" class="comuna">
        <?php echo csrf_campo(); ?>
        <input type="hidden" name="id" value="<?php echo $n; ?>">
        <div class="form-group">
            <label for="nombre-<?php echo $n; ?>"><?php echo $n ? 'Comuna' : 'Agregar comuna'; ?></label>
            <input type="text" name="nombre" id="nombre-<?php echo $n; ?>" maxlength="60" value="<?php echo e($comuna['nombre']); ?>" required>
        </div>
        <div class="form-group">
            <label for="costo-<?php echo $n; ?>">Envío ($)</label>
            <input type="number" name="costo_envio" id="costo-<?php echo $n; ?>" min="0" max="100000" step="1" value="<?php echo e($comuna['costo_envio']); ?>" required>
        </div>
        <button type="submit" name="accion" value="guardar_comuna" class="<?php echo $n ? 'action-btn edit' : 'btn-submit'; ?>"><?php echo $n ? 'Guardar' : 'Agregar'; ?></button>
        <?php if ($n): ?>
        <button type="submit" name="accion" value="eliminar_comuna" class="action-btn delete" formnovalidate onclick="return confirm('¿Dejar de entregar en esta comuna?');">Eliminar</button>
        <?php endif; ?>
    </form>
    <?php endforeach; ?>
</div>

<?php include 'footer.php'; ?>
