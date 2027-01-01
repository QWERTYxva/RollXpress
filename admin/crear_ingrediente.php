<?php
// admin/crear_ingrediente.php
require_once 'seguridad.php';
$ingrediente = ['id' => '', 'nombre' => '', 'tipo' => 'proteina', 'precio_adicional' => '0'];
$page_title = 'Añadir ingrediente';
include 'formulario_ingrediente.php';
