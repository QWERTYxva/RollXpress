<?php
// checkout.php - VERSIÓN FINAL Y SINCRONIZADA

require_once __DIR__ . '/sesion.php';
require_once 'db.php';

// Si no hay un usuario en la sesión, lo redirigimos al login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout');
    exit();
}

$usuario_id = $_SESSION['user_id'];

// Obtenemos los items del carrito para el usuario.
$stmt = $pdo->prepare(
    "SELECT ci.id, ci.is_custom, ci.cantidad, ci.custom_nombre, ci.custom_precio, ci.custom_descripcion, p.nombre, p.precio
    FROM carrito_items ci
    LEFT JOIN productos p ON ci.producto_id = p.id
    WHERE ci.usuario_id = ?"
);
$stmt->execute([$usuario_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Si el carrito está vacío, no tiene sentido estar aquí.
if (empty($cart_items)) {
    header('Location: menu.php?mensaje=carrito_vacio');
    exit();
}

// --- PASO CLAVE: CALCULAR EL TOTAL ---
$total = 0;
foreach ($cart_items as $item) {
    $precio_item = ($item['is_custom'] == 1) ? $item['custom_precio'] : $item['precio'];
    $total += $precio_item * $item['cantidad'];
}

// Mensajes que pueden llegar desde iniciar_pago.php y confirmar_pago.php
$mensajes_error = [
    'anulado' => 'El pago fue anulado o se agotó el tiempo. No se hizo ningún cobro.',
    'rechazado' => 'Tu pago fue rechazado. Prueba con otra tarjeta.',
    'carrito_cambio' => 'Tu carrito cambió. Revisa el nuevo total antes de pagar.',
    'sin_direccion' => 'Agrega tu dirección de entrega en tu perfil antes de pagar.',
    'webpay' => 'No pudimos conectar con Webpay. Inténtalo de nuevo.',
];

$page_title = "Revisa y paga";
$stmt = $pdo->prepare("SELECT nombre, telefono, direccion FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$cliente = $stmt->fetch();
$direccion = trim((string)($cliente['direccion'] ?? ''));

include 'header.php';
?>
<main>
    <div class="page-head">
        <div class="container container-angosto"><h1>Revisa y paga</h1></div>
    </div>
    <section class="section">
        <div class="container container-angosto">
            <?php if (isset($_GET['error'])): ?>
            <p class="form-message error" role="alert"><?= htmlspecialchars((is_string($_GET['error']) ? $mensajes_error[$_GET['error']] ?? null : null) ?? 'No se pudo procesar el pago. Inténtalo de nuevo.') ?></p>
            <?php endif; ?>

            <div class="dos-columnas pago">
                <div class="panel">
                    <h2>Tu pedido</h2>
                    <?php foreach ($cart_items as $item): ?>
                    <?php $propio = $item['is_custom'] == 1; ?>
                    <div class="linea-pedido">
                        <div>
                            <?= (int)$item['cantidad'] ?> x <?= htmlspecialchars($propio ? ($item['custom_nombre'] ?: 'Roll Personalizado') : (string)$item['nombre']) ?>
                            <?php if ($propio && $item['custom_descripcion']): ?><small><?= htmlspecialchars($item['custom_descripcion']) ?></small><?php endif; ?>
                        </div>
                        <span>$<?= number_format(($propio ? $item['custom_precio'] : $item['precio']) * $item['cantidad'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="linea-pedido linea-total"><span>Total</span><span>$<?= number_format($total, 0, ',', '.') ?></span></div>
                </div>

                <div class="panel">
                    <h2>Entrega</h2>
                    <div class="dato">
                        <?php if ($direccion !== ''): ?>
                        <strong><?= htmlspecialchars($direccion) ?></strong>
                        <span><?= htmlspecialchars($cliente['nombre']) ?><?= $cliente['telefono'] ? ', ' . htmlspecialchars($cliente['telefono']) : '' ?></span>
                        <?php else: ?>
                        <strong>Falta tu dirección de entrega</strong>
                        <?php endif; ?>
                        <a href="perfil.php?editar=datos#datos"><?= $direccion !== '' ? 'Cambiar mis datos' : 'Agregar mi dirección' ?></a>
                    </div>
                    <form action="iniciar_pago.php" method="POST">
                        <input type="hidden" name="total_mostrado" value="<?= (int)$total ?>">
                        <button type="submit" class="btn btn-primary btn-lg btn-block"<?= $direccion === '' ? ' disabled' : '' ?>>Pagar $<?= number_format($total, 0, ',', '.') ?> con Webpay</button>
                    </form>
                    <p class="nota">Pagas en el sitio de Transbank, con crédito, débito o prepago. Luego vuelves aquí.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
