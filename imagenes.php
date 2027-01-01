<?php
// imagenes.php - Foto de un producto, o una genérica si no tiene o falta el archivo
function tiene_foto(?string $ruta): bool
{
    return $ruta && is_file(__DIR__ . '/' . $ruta);
}

function imagen_producto(?string $ruta): string
{
    return tiene_foto($ruta) ? $ruta : 'img/sushi-hero.webp';
}

// Tarjeta de un producto. Sin foto propia, se dibuja el roll según los ingredientes de su descripción (js/roll.js).
function tarjeta_producto(array $p, string $titulo = 'h2'): void
{
    $e = fn($texto) => htmlspecialchars((string)$texto);
    preg_match_all('/salm[oó]n|at[uú]n|camar[oó]n|kanikama|pollo|carne|cerdo|palta|queso|ceboll[ií]n|pepino|s[eé]samo|ciboulette|panko/iu', (string)$p['descripcion'], $m);
    $ingredientes = array_unique(array_map('mb_strtolower', $m[0]));
    ?>
    <article class="menu-item" data-id="<?= (int)$p['id'] ?>" data-name="<?= $e($p['nombre']) ?>" data-category="<?= $e($p['categoria']) ?>">
        <div class="menu-item-foto">
            <?php if ($ingredientes && !tiene_foto($p['imagen'])): ?>
            <svg class="roll" data-roll="<?= $e(implode(', ', $ingredientes)) ?>" viewBox="-162 -162 324 324" aria-hidden="true"></svg>
            <?php else: ?>
            <img src="<?= $e(imagen_producto($p['imagen'])) ?>" alt="" loading="lazy">
            <?php endif; ?>
        </div>
        <div class="menu-item-content">
            <?php if ($p['popular']): ?><span class="menu-item-popular">Popular</span><?php endif; ?>
            <<?= $titulo ?> class="menu-item-title"><?= $e($p['nombre']) ?></<?= $titulo ?>>
            <p class="menu-item-description"><?= $e($p['descripcion']) ?></p>
            <div class="menu-item-footer">
                <span class="menu-item-price">$<?= number_format($p['precio'], 0, ',', '.') ?></span>
                <?php if ($p['disponible']): ?>
                <button type="button" class="btn btn-primary add-to-cart-btn" aria-label="Añadir <?= $e($p['nombre']) ?>">Añadir</button>
                <?php else: ?>
                <span class="agotado">Agotado</span>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
}

// Invitación a armar un roll propio, al final de la grilla de productos
function tarjeta_crear_roll(string $titulo = 'h2'): void
{
    ?>
    <article class="menu-item menu-item-crear">
        <div class="menu-item-foto"><svg class="roll" data-roll="" viewBox="-162 -162 324 324" aria-hidden="true"></svg></div>
        <div class="menu-item-content">
            <<?= $titulo ?> class="menu-item-title">¿Lo quieres a tu manera?</<?= $titulo ?>>
            <p class="menu-item-description">Elige los ingredientes y arma tu propio roll.</p>
            <div class="menu-item-footer">
                <span class="menu-item-price">Desde $4.990</span>
                <a href="personalizado.php" class="btn btn-linea">Crear mi roll</a>
            </div>
        </div>
    </article>
    <?php
}
