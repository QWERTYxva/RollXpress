<?php
// admin/header.php
require_once 'seguridad.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?php echo e($page_title ?? 'Panel de Administración'); ?> - RollXpress</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/estilos.php'; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <?php include 'nav.php'; ?>
    <div class="admin-content">
    <?php if (isset($_SESSION['aviso'])): [$tipo, $texto] = $_SESSION['aviso']; unset($_SESSION['aviso']); ?>
    <p class="<?php echo $tipo; ?>-message" role="<?php echo $tipo === 'error' ? 'alert' : 'status'; ?>"><?php echo e($texto); ?></p>
    <?php endif; ?>
