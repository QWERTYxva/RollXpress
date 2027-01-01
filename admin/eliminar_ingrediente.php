<?php
// admin/eliminar_ingrediente.php
require_once 'seguridad.php';
exigir_post();

$pdo->prepare("DELETE FROM ingredientes WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
avisar('Ingrediente eliminado.');
header('Location: ingredientes.php');
