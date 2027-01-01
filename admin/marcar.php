<?php
// admin/marcar.php - Interruptores de las listas: disponible, destacado y popular
require_once 'seguridad.php';
exigir_post();

// Listas cerradas: los nombres de la tabla y la columna van en la consulta
$campos = ['productos' => ['disponible', 'destacado', 'popular'], 'ingredientes' => ['disponible']];
$tabla = $_POST['tabla'] ?? '';
$campo = $_POST['campo'] ?? '';
if (!is_string($tabla) || !in_array($campo, $campos[$tabla] ?? [], true)) {
    http_response_code(400);
    exit('Cambio no válido.');
}
$pdo->prepare("UPDATE $tabla SET $campo = ? WHERE id = ?")->execute([($_POST['valor'] ?? '') === '1' ? 1 : 0, (int)($_POST['id'] ?? 0)]);
header("Location: $tabla.php");
