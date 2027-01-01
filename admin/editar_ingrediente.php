<?php
// admin/editar_ingrediente.php
require_once 'seguridad.php';

$stmt = $pdo->prepare("SELECT * FROM ingredientes WHERE id = ?");
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$ingrediente = $stmt->fetch();
if (!$ingrediente) {
    header('Location: ingredientes.php');
    exit();
}
$page_title = 'Editar Ingrediente';
include 'formulario_ingrediente.php';
