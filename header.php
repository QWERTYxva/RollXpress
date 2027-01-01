<?php
// header.php
require_once __DIR__ . '/sesion.php';

$page_title = $page_title ?? "RollXpress";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - RollXpress</title>
    <meta name="description" content="Sushi a domicilio en La Cisterna. Elige un roll del menú o crea el tuyo.">
    <meta name="theme-color" content="#14301f">
    <?php include 'estilos.php'; ?>
    <link rel="stylesheet" href="css/stylesnav.css?v=4.3">
    <link rel="stylesheet" href="css/stylespersonalizado.css?v=4.3">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body<?php if (isset($_SESSION['user_id'])) echo ' class="logged-in"'; ?>>
    <?php include_once 'nav.php'; ?>
