<?php
// personalizado.php - Creador de rolls
$page_title = "Crea tu roll";
require_once 'db.php';

$ingredientes_por_tipo = [];
foreach ($pdo->query("SELECT * FROM ingredientes ORDER BY tipo, nombre") as $ingrediente) {
    $ingredientes_por_tipo[$ingrediente['tipo']][] = $ingrediente;
}
$grupos = [
    'proteina' => ['Proteínas', 'las que quieras'],
    'vegetal' => ['Vegetales y queso', 'los que quieras'],
    'topping' => ['Cobertura', 'elige una'],
];

include 'header.php';
?>
<main>
    <div class="page-head">
        <div class="container">
            <h1>Crea tu roll</h1>
            <p>La base de arroz y nori cuesta $4.990. Lo que va adentro lo decides tú.</p>
        </div>
    </div>
    <section class="section">
        <div class="container builder">
            <aside class="builder-summary panel" aria-label="Tu roll">
                <svg class="roll builder-roll" viewBox="-162 -162 324 324" aria-hidden="true"></svg>
                <h2>Tu roll</h2>
                <div class="summary-item summary-base"><span>Base de arroz y nori</span><span>$4.990</span></div>
                <div id="summary-list"></div>
                <div class="summary-total"><span>Total</span><span id="final-price" aria-live="polite">$4.990</span></div>
                <button type="button" id="add-custom-to-cart" class="btn btn-primary btn-block" disabled>Elige un ingrediente</button>
            </aside>

            <form id="sushi-builder-form">
                <?php foreach ($grupos as $tipo => [$titulo, $ayuda]): ?>
                <?php if (empty($ingredientes_por_tipo[$tipo])) continue; ?>
                <fieldset class="builder-group">
                    <legend><?php echo $titulo; ?> <small>(<?php echo $ayuda; ?>)</small></legend>
                    <div class="opciones">
                        <?php if ($tipo === 'topping'): ?>
                        <div class="opcion">
                            <input type="radio" name="topping" id="sin-cobertura" value="" checked>
                            <label for="sin-cobertura">Sin cobertura</label>
                        </div>
                        <?php endif; ?>
                        <?php foreach ($ingredientes_por_tipo[$tipo] as $ing): ?>
                        <div class="opcion">
                            <input type="<?php echo $tipo === 'topping' ? 'radio' : 'checkbox'; ?>" name="<?php echo $tipo === 'topping' ? 'topping' : 'ingrediente[]'; ?>" id="ing-<?php echo $ing['id']; ?>" value="<?php echo $ing['id']; ?>" data-nombre="<?php echo htmlspecialchars($ing['nombre']); ?>" data-precio="<?php echo $ing['precio_adicional']; ?>"<?php if (!$ing['disponible']) echo ' disabled'; ?>>
                            <label for="ing-<?php echo $ing['id']; ?>">
                                <span><?php echo htmlspecialchars($ing['nombre']); ?></span>
                                <span class="ingrediente-precio"><?php echo $ing['disponible'] ? '+$' . number_format($ing['precio_adicional'], 0, ',', '.') : 'Agotado'; ?></span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <?php endforeach; ?>
            </form>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
