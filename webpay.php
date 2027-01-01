<?php
// webpay.php - Funciones compartidas por iniciar_pago.php y confirmar_pago.php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use Transbank\Webpay\Options;
use Transbank\Webpay\WebpayPlus;
use Transbank\Webpay\WebpayPlus\Transaction;

function webpay_transaccion(): Transaction
{
    if (!WEBPAY_PRODUCCION) {
        return new Transaction(Options::forIntegration(WebpayPlus::DEFAULT_COMMERCE_CODE, WebpayPlus::DEFAULT_API_KEY));
    }
    if (WEBPAY_CODIGO_COMERCIO === '' || WEBPAY_API_KEY === '' || SITE_URL === '') {
        throw new RuntimeException('Faltan los datos de Webpay o SITE_URL en config.local.php.');
    }
    return new Transaction(Options::forProduction(WEBPAY_CODIGO_COMERCIO, WEBPAY_API_KEY));
}

// Dirección a la que Webpay devuelve al cliente después de pagar.
function webpay_url_retorno(): string
{
    if (SITE_URL !== '') {
        return rtrim(SITE_URL, '/') . '/confirmar_pago.php';
    }
    $protocolo = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $carpeta = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    return $protocolo . '://' . $_SERVER['HTTP_HOST'] . $carpeta . '/confirmar_pago.php';
}
