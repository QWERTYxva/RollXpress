<?php
// nav.php - Barra de navegación
$pagina_actual = basename($_SERVER['PHP_SELF']);
$enlaces = ['index.php' => 'Inicio', 'menu.php' => 'Menú', 'personalizado.php' => 'Crea tu roll', 'contacto.php' => 'Contacto'];
?>
<header class="header">
    <div class="container header-container">
        <a href="index.php" class="logo-link" aria-label="RollXpress, ir al inicio"><?php include 'logo.php'; ?></a>

        <nav class="nav" id="nav" aria-label="Principal">
            <ul class="nav-links">
                <?php foreach ($enlaces as $archivo => $texto): ?>
                <li><a href="<?php echo $archivo; ?>" class="nav-link<?php if ($pagina_actual === $archivo) echo ' active" aria-current="page'; ?>"><?php echo $texto; ?></a></li>
                <?php endforeach; ?>
                <?php if (!isset($_SESSION['user_id'])): ?>
                <li><a href="login.php" class="nav-link">Iniciar sesión</a></li>
                <li><a href="registro.php" class="nav-link nav-link-btn">Crear cuenta</a></li>
                <?php endif; ?>
            </ul>
        </nav>

        <?php if (isset($_SESSION['user_id'])): ?>
        <div class="user-menu">
            <button type="button" class="icon-btn dropdown-toggle" aria-label="Mi cuenta" aria-expanded="false"><i class="fas fa-user" aria-hidden="true"></i></button>
            <div class="dropdown-menu">
                <a href="pedidos.php" class="dropdown-item"><i class="fas fa-receipt" aria-hidden="true"></i>Mis pedidos</a>
                <a href="perfil.php" class="dropdown-item"><i class="fas fa-user-pen" aria-hidden="true"></i>Mi perfil</a>
                <a href="logout.php" class="dropdown-item"><i class="fas fa-right-from-bracket" aria-hidden="true"></i>Cerrar sesión</a>
            </div>
        </div>
        <button type="button" class="icon-btn cart-open-btn" aria-label="Ver mi pedido">
            <i class="fas fa-shopping-bag" aria-hidden="true"></i><span class="cart-item-count">0</span>
        </button>
        <?php endif; ?>

        <button type="button" class="icon-btn nav-toggle" aria-label="Menú de navegación" aria-expanded="false" aria-controls="nav"><i class="fas fa-bars" aria-hidden="true"></i></button>
    </div>
</header>
