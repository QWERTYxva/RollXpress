<?php
// pedidos.php
require_once __DIR__ . '/sesion.php';
require_once 'db.php';

// Seguridad: Si no hay un usuario en la sesión, lo redirigimos al login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$usuario_id = $_SESSION['user_id'];
if (($_GET['pago'] ?? '') === 'exitoso') unset($_SESSION['notas_pedido']); // ya van en el pedido

// Obtenemos todos los pedidos del usuario, ordenados del más reciente al más antiguo.
$stmt = $pdo->prepare("SELECT * FROM pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC");
$stmt->execute([$usuario_id]);
$pedidos = $stmt->fetchAll();

// --- Título de la página e inclusión del header ---
$page_title = "Mis Pedidos";
// Recorrido normal de un pedido. "Cancelado" queda fuera y se muestra aparte.
$etapas = ['Recibido', 'En preparación', 'En reparto', 'Completado'];

include 'header.php';
?>
<main>
    <div class="page-head">
        <div class="container container-angosto"><h1>Mis pedidos</h1></div>
    </div>
    <section class="section">
        <div class="container container-angosto">
            <?php if (($_GET['pago'] ?? '') === 'exitoso'): ?>
            <p class="form-message success" role="status">Pago aprobado. Ya recibimos tu pedido.</p>
            <?php endif; ?>

            <?php if (empty($pedidos)): ?>
            <div class="vacio">
                <svg class="roll" data-roll="" viewBox="-162 -162 324 324" aria-hidden="true"></svg>
                <h2>Todavía no has pedido</h2>
                <p>Cuando pagues un pedido, podrás seguirlo desde aquí.</p>
                <a href="menu.php" class="btn btn-primary">Ver el menú</a>
            </div>
            <?php endif; ?>

            <div class="pedidos-lista">
                <?php foreach ($pedidos as $pedido): ?>
                <article class="panel">
                    <div class="pedido-cabeza">
                        <h2>Pedido #<?= (int)$pedido['id'] ?></h2>
                        <time datetime="<?= date('Y-m-d\TH:i', strtotime($pedido['fecha_pedido'])) ?>"><?= date('d/m/Y, H:i', strtotime($pedido['fecha_pedido'])) ?></time>
                    </div>

                    <?php $actual = array_search($pedido['estado'], $etapas, true); ?>
                    <?php if ($actual === false): ?>
                    <p class="form-message pedido-cancelado<?= $pedido['estado'] === 'Cancelado' ? ' error' : '' ?>"><?= htmlspecialchars($pedido['estado']) ?></p>
                    <?php else: ?>
                    <ol class="etapas" aria-label="Estado: <?= htmlspecialchars($pedido['estado']) ?>">
                        <?php foreach ($etapas as $i => $etapa): ?>
                        <?php $lista = $i < $actual || $actual === count($etapas) - 1; ?>
                        <li class="<?= $lista ? 'lista' : '' ?><?= $i === $actual ? ' actual' : '' ?>"<?= $i === $actual ? ' aria-current="step"' : '' ?>><?= $etapa ?></li>
                        <?php endforeach; ?>
                    </ol>
                    <?php endif; ?>

                    <?php foreach (json_decode($pedido['detalles_del_pedido'], true) ?: [] as $item): ?>
                    <div class="linea-pedido">
                        <div><?= (int)$item['cantidad'] ?> x <?= htmlspecialchars($item['nombre']) ?>
                        <?php if (!empty($item['descripcion'])): ?><small><?= htmlspecialchars($item['descripcion']) ?></small><?php endif; ?></div>
                    </div>
                    <?php endforeach; ?>
                    <?php if ($pedido['costo_envio']): ?>
                    <div class="linea-pedido"><span>Envío</span><span>$<?= number_format($pedido['costo_envio'], 0, ',', '.') ?></span></div>
                    <?php endif; ?>
                    <?php if ($pedido['notas'] !== ''): ?><p class="pedido-notas">Tus indicaciones: <?= nl2br(htmlspecialchars($pedido['notas'])) ?></p><?php endif; ?>
                    <div class="pedido-pie">
                        <span>Entrega en <?= htmlspecialchars((string)$pedido['direccion_entrega']) ?></span>
                        <strong>Total $<?= number_format($pedido['total'], 0, ',', '.') ?></strong>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
