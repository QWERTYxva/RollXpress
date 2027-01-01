<?php
// admin/crear_producto.php
require_once 'seguridad.php';
$producto = ['id' => '', 'nombre' => '', 'descripcion' => '', 'precio' => '', 'categoria' => '', 'imagen' => '', 'popular' => 0, 'destacado' => 0];
$page_title = 'Añadir Producto';
include 'formulario_producto.php';
