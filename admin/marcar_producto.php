<?php
// admin/marcar_producto.php - Marca o desmarca un producto como destacado o popular desde la lista
require_once 'seguridad.php';
exigir_post();

$campo = $_POST['campo'] ?? '';
if (in_array($campo, ['destacado', 'popular'], true)) { // lista cerrada: el nombre de la columna va en la consulta
    $pdo->prepare("UPDATE productos SET $campo = ? WHERE id = ?")->execute([($_POST['valor'] ?? '') === '1' ? 1 : 0, (int)($_POST['id'] ?? 0)]);
}
header('Location: productos.php');
