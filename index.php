<?php
// index.php
$page_title = "Sushi en La Cisterna";
require_once 'db.php';
require_once 'imagenes.php';
require_once 'horario.php';

$productos_destacados = $pdo->query("SELECT * FROM productos WHERE destacado = 1 ORDER BY nombre")->fetchAll();

// Ingredientes para jugar en la portada, con una combinación ya elegida
$ingredientes = $pdo->query("SELECT * FROM ingredientes WHERE disponible = 1 ORDER BY tipo, id")->fetchAll();
$elegidos = ['Salmón', 'Palta', 'Queso Crema', 'Sésamo'];
$precio = 4990;
foreach ($ingredientes as $ing) if (in_array($ing['nombre'], $elegidos, true)) $precio += $ing['precio_adicional'];
[$abierto, $texto_horario] = estado_tienda($pdo);

include 'header.php';
?>
<main>
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <h1>Tú lo armas, nosotros lo enrollamos</h1>
                <p class="hero-text">Toca los ingredientes, mira cómo queda y pídelo. Llega recién hecho a tu casa en La Cisterna.</p>
                <p class="horario<?php if ($abierto) echo ' abierto'; ?>"><?php echo $texto_horario; ?></p>
            </div>
            <div class="hero-armador">
                <svg class="roll hero-roll" viewBox="-162 -162 324 324" aria-hidden="true"></svg>
                <div class="hero-chips" role="group" aria-label="Ingredientes de tu roll">
                    <?php foreach ($ingredientes as $ing): ?>
                    <button type="button" class="chip" aria-pressed="<?php echo in_array($ing['nombre'], $elegidos, true) ? 'true' : 'false'; ?>" data-id="<?php echo (int)$ing['id']; ?>" data-tipo="<?php echo $ing['tipo']; ?>" data-precio="<?php echo (int)$ing['precio_adicional']; ?>"><?php echo htmlspecialchars($ing['nombre']); ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="hero-acciones">
                    <button type="button" class="btn btn-primary btn-lg" id="hero-seguir">Pedir este roll, $<?php echo number_format($precio, 0, ',', '.'); ?></button>
                    <a href="menu.php" class="btn btn-linea btn-lg">Ver el menú</a>
                </div>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2>Los favoritos de la casa</h2>
                <a href="menu.php">Ver todo el menú</a>
            </div>
            <div class="menu-grid">
                <?php foreach ($productos_destacados as $producto) tarjeta_producto($producto, 'h3'); ?>
                <?php tarjeta_crear_roll('h3'); ?>
            </div>
        </div>
    </section>

    <section class="section banda">
        <div class="container">
            <div class="section-head"><h2>De tu antojo a tu puerta</h2></div>
            <ol class="pasos">
                <li><h3>Elige o crea</h3><p>Uno de la casa o uno inventado por ti.</p></li>
                <li><h3>Paga con Webpay</h3><p>Con tarjeta de crédito, débito o prepago.</p></li>
                <li><h3>Espéralo en casa</h3><p>En tu cuenta ves si lo estamos preparando o ya va en camino.</p></li>
            </ol>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <h2>Míranos en Instagram</h2>
                <a href="https://www.instagram.com/rollxpress._/" target="_blank" rel="noopener">@rollxpress._</a>
            </div>
            <div class="galeria">
                <img src="img/chef.webp" alt="Mano sirviendo nigiris de salmón en una tabla" loading="lazy">
                <img src="img/menu-bg.webp" alt="Rolls y nigiris vistos desde arriba" loading="lazy">
                <img src="img/nosotros-bg.webp" alt="Rolls variados sobre madera" loading="lazy">
                <img src="img/sushi-hero.webp" alt="Plato con rolls y salsa de soya" loading="lazy">
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
