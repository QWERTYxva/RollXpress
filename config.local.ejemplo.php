<?php
// Copia este archivo como config.local.php y pon ahí los datos reales que te entrega Transbank.
// config.local.php está en .gitignore: nunca lo subas a Git.

define('WEBPAY_PRODUCCION', true);
define('WEBPAY_CODIGO_COMERCIO', 'TU_CODIGO_DE_COMERCIO');
define('WEBPAY_API_KEY', 'TU_API_KEY_SECRETA');
define('SITE_URL', 'https://tudominio.cl');

// Correo que envía los mensajes del formulario de contacto (te lo da tu hosting)
define('SMTP_HOST', 'mail.tudominio.cl');
define('SMTP_USUARIO', 'contacto@tudominio.cl');
define('SMTP_CLAVE', 'LA_CLAVE_DE_ESE_CORREO');
