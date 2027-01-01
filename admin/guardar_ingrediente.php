<?php
// admin/guardar_ingrediente.php
require_once 'seguridad.php';
exigir_post();

$id = (int)($_POST['id'] ?? 0);
$ingrediente = [
    'id' => $id ?: '',
    'nombre' => trim((string)($_POST['nombre'] ?? '')),
    'tipo' => (string)($_POST['tipo'] ?? ''),
    'precio_adicional' => (int)($_POST['precio_adicional'] ?? 0),
];
if ($ingrediente['nombre'] === '' || !isset(TIPOS_INGREDIENTE[$ingrediente['tipo']]) || $ingrediente['precio_adicional'] < 0) {
    $error = 'Completa el nombre, el tipo y un precio que no sea negativo.';
    $page_title = $id ? 'Editar ingrediente' : 'Añadir ingrediente';
    include 'formulario_ingrediente.php';
    exit();
}

$valores = [$ingrediente['nombre'], $ingrediente['tipo'], $ingrediente['precio_adicional']];
if ($id) {
    $pdo->prepare("UPDATE ingredientes SET nombre = ?, tipo = ?, precio_adicional = ? WHERE id = ?")->execute([...$valores, $id]);
} else {
    $pdo->prepare("INSERT INTO ingredientes (nombre, tipo, precio_adicional) VALUES (?, ?, ?)")->execute($valores);
}
avisar('Guardado: ' . $ingrediente['nombre'] . '.');
header('Location: ingredientes.php');
