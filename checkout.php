<?php
// checkout.php - VERSIÓN FINAL Y SINCRONIZADA

require_once __DIR__ . '/sesion.php';
require_once 'db.php';
require_once 'carrito.php';
require_once 'horario.php';

// Si no hay un usuario en la sesión, lo redirigimos al login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=checkout');
    exit();
}

$usuario_id = $_SESSION['user_id'];

$cart_items = carrito_items($pdo, $usuario_id);

// Si el carrito está vacío, no tiene sentido estar aquí.
if (empty($cart_items)) {
    header('Location: menu.php?mensaje=carrito_vacio');
    exit();
}

$subtotal = carrito_total($cart_items);
$hay_agotados = array_filter(array_column($cart_items, 'agotado')) !== [];
[$abierto, $texto_horario] = estado_tienda($pdo);

// Mensajes que pueden llegar desde iniciar_pago.php y confirmar_pago.php
$mensajes_error = [
    'anulado' => 'El pago fue anulado o se agotó el tiempo. No se hizo ningún cobro.',
    'rechazado' => 'Tu pago fue rechazado. Prueba con otra tarjeta.',
    'carrito_cambio' => 'Tu carrito cambió. Revisa el nuevo total antes de pagar.',
    'sin_direccion' => 'Agrega tu dirección de entrega en tu perfil antes de pagar.',
    'cerrado' => 'La tienda cerró antes de que pagaras. No se hizo ningún cobro.',
    'agotado' => 'Algo de tu pedido se agotó. Elimínalo del carrito para poder pagar.',
    'comuna' => 'Elige la comuna de entrega. Si ya lo hiciste, revisa el costo de envío: puede haber cambiado.',
    'webpay' => 'No pudimos conectar con Webpay. Inténtalo de nuevo.',
];

$page_title = "Revisa y paga";
$stmt = $pdo->prepare("SELECT nombre, telefono, direccion, comuna_id FROM usuarios WHERE id = ?");
$stmt->execute([$usuario_id]);
$cliente = $stmt->fetch();
$direccion = trim((string)($cliente['direccion'] ?? ''));

// El envío depende de la comuna. Se recuerda la del último pago.
$comunas = $pdo->query("SELECT * FROM comunas ORDER BY nombre")->fetchAll();
$envio = array_column($comunas, 'costo_envio', 'id')[$cliente['comuna_id']] ?? null;
$total = $subtotal + (int)$envio;
$no_puede_pagar = match (true) { // texto del botón cuando no se puede pagar
    !$abierto => $texto_horario,
    $hay_agotados => 'Quita lo agotado para pagar',
    $direccion === '' => 'Falta tu dirección',
    default => null,
};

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
                    <div class="linea-pedido">
                        <div>
                            <?= $item['cantidad'] ?> x <?= htmlspecialchars($item['nombre']) ?>
                            <?php if ($item['descripcion']): ?><small><?= htmlspecialchars($item['descripcion']) ?></small><?php endif; ?>
                            <?php if ($item['agotado']): ?><small class="linea-agotado"><?= htmlspecialchars($item['agotado']) ?></small><?php endif; ?>
                        </div>
                        <span>$<?= number_format($item['precio'] * $item['cantidad'], 0, ',', '.') ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="linea-pedido"><span>Envío</span><span id="envio"><?= $envio === null ? 'Elige tu comuna' : ($envio ? '$' . number_format($envio, 0, ',', '.') : 'Gratis') ?></span></div>
                    <div class="linea-pedido linea-total"><span>Total</span><span id="total">$<?= number_format($total, 0, ',', '.') ?></span></div>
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
                        <input type="hidden" name="total_mostrado" value="<?= $subtotal ?>">
                        <div class="form-group">
                            <label for="comuna">Comuna de entrega</label>
                            <select name="comuna" id="comuna" data-subtotal="<?= $subtotal ?>" required>
                                <option value="">Elige tu comuna</option>
                                <?php foreach ($comunas as $c): // el valor lleva el costo que vio el cliente, para comprobarlo antes de cobrar ?>
                                <option value="<?= $c['id'] . ':' . $c['costo_envio'] ?>" data-envio="<?= $c['costo_envio'] ?>"<?= $c['id'] === $cliente['comuna_id'] ? ' selected' : '' ?>><?= htmlspecialchars($c['nombre']) ?>, envío <?= $c['costo_envio'] ? '$' . number_format($c['costo_envio'], 0, ',', '.') : 'gratis' ?></option>
                                <?php endforeach; ?>
                            </select>
                            <p class="form-ayuda">Solo entregamos en las comunas de esta lista.</p>
                        </div>
                        <div class="form-group">
                            <label for="notas">Indicaciones (opcional)</label>
                            <textarea name="notas" id="notas" rows="3" maxlength="300" aria-describedby="ayuda-notas"><?= htmlspecialchars($_SESSION['notas_pedido'] ?? '') ?></textarea>
                            <p class="form-ayuda" id="ayuda-notas">Número de depto, alergias o algo que no quieras en tu roll.</p>
                        </div>
                        <button type="submit" id="pagar" class="btn btn-primary btn-lg btn-block"<?= $no_puede_pagar ? ' disabled' : '' ?>><?= $no_puede_pagar ?? 'Pagar $' . number_format($total, 0, ',', '.') . ' con Webpay' ?></button>
                    </form>
                    <p class="nota">Pagas en el sitio de Transbank, con crédito, débito o prepago. Luego vuelves aquí.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
