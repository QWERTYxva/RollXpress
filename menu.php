<?php
$page_title = "Menú";
require_once 'db.php';
require_once 'imagenes.php';
require_once 'horario.php';
[$abierto, $texto_horario] = estado_tienda($pdo);
$menu_items = $pdo->query("SELECT * FROM productos ORDER BY categoria, nombre")->fetchAll();

// Un filtro por cada categoría que exista en la base de datos
$categorias = array_unique(array_filter(array_column($menu_items, 'categoria')));
$nombres_categoria = ['roll' => 'Rolls', 'acompanamiento' => 'Acompañamientos', 'bebestible' => 'Bebestibles'];

include 'header.php';
?>
<main>
    <div class="page-head">
        <div class="container"><h1>El menú</h1>
            <p>Añade todo lo que quieras y paga al final.</p>
            <?php if (!$abierto): ?><p class="horario"><?php echo $texto_horario; ?></p><?php endif; ?></div>
    </div>
    <section class="section">
        <div class="container">
            <?php if (($_GET['mensaje'] ?? '') === 'carrito_vacio'): ?>
            <p class="form-message" role="status">Tu pedido está vacío. Añade algo del menú para poder pagar.</p>
            <?php endif; ?>

            <div class="menu-filters" role="group" aria-label="Filtrar por categoría">
                <button type="button" class="filter-btn active" aria-pressed="true" data-filter="all">Todos</button>
                <?php foreach ($categorias as $categoria): ?>
                <button type="button" class="filter-btn" aria-pressed="false" data-filter="<?php echo htmlspecialchars($categoria); ?>"><?php echo htmlspecialchars($nombres_categoria[$categoria] ?? mb_convert_case($categoria, MB_CASE_TITLE)); ?></button>
                <?php endforeach; ?>
            </div>

            <div class="menu-grid">
                <?php foreach ($menu_items as $item) tarjeta_producto($item); ?>
                <?php tarjeta_crear_roll(); ?>
            </div>
        </div>
    </section>
</main>

<?php include 'footer.php'; ?>
