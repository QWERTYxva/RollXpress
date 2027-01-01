<?php
// admin/eliminar_producto.php
require_once 'seguridad.php';
exigir_post();

$pdo->prepare("DELETE FROM productos WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
avisar('Producto eliminado.');
header('Location: productos.php');
