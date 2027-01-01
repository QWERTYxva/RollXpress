<?php

// Valores privados o propios de cada servidor (claves reales, URL del sitio).
// Ese archivo NO se sube a Git; usa config.local.ejemplo.php como plantilla.
if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// --- 1. Configuración de la Base de Datos ---
$db_host = "127.0.0.1";          // Host de la base de datos (127.0.0.1 para Laragon)
$db_name = "rollxpress";         // Nombre de tu base de datos
$db_user = "root";               // Usuario de la base de datos
$db_pass = "";                   // Contraseña (usualmente vacía en Laragon)
$db_charset = "utf8mb4";         // Juego de caracteres (muy recomendado)

// --- 2. Webpay Plus (Transbank) ---
// Por defecto se usa el ambiente de INTEGRACIÓN: pagos de prueba, sin dinero real.
// Para cobrar de verdad, define estas constantes en config.local.php.
defined('WEBPAY_PRODUCCION') || define('WEBPAY_PRODUCCION', false);
defined('WEBPAY_CODIGO_COMERCIO') || define('WEBPAY_CODIGO_COMERCIO', '');
defined('WEBPAY_API_KEY') || define('WEBPAY_API_KEY', '');

// URL pública del sitio, sin "/" al final. Vacía = se detecta sola (solo para desarrollo).
defined('SITE_URL') || define('SITE_URL', '');

// --- 3. Correo del formulario de contacto (complétalo en config.local.php) ---
defined('SMTP_HOST') || define('SMTP_HOST', '');
defined('SMTP_USUARIO') || define('SMTP_USUARIO', '');
defined('SMTP_CLAVE') || define('SMTP_CLAVE', '');
defined('CORREO_CONTACTO') || define('CORREO_CONTACTO', SMTP_USUARIO); // Quién recibe los mensajes

// Los errores se muestran solo mientras desarrollas; en producción quedan en el log.
ini_set('display_errors', WEBPAY_PRODUCCION ? '0' : '1');
error_reporting(E_ALL);
