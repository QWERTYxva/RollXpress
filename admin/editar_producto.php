<?php
// admin/editar_producto.php
require_once 'seguridad.php';

$stmt = $pdo->prepare("SELECT * FROM productos WHERE id = ?");
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$producto = $stmt->fetch();
if (!$producto) {
    header('Location: productos.php');
    exit();
}
$page_title = 'Editar producto';
include 'formulario_producto.php';
