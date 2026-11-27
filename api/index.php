<?php
// Punto de entrada de la API: todas las peticiones llegan aquí (ver .htaccess)
define('APP_ACTIVE', TRUE);

// Los errores de PHP no deben ensuciar la respuesta JSON
ini_set('display_errors', '0');

include_once __DIR__ . '/config.php';
include_once __DIR__ . '/lib.php';
include_once __DIR__ . '/router.php';

try {
    router::start();
} catch (ValidationException $e) {
    response_error($e->getMessage(), 400);
} catch (RuntimeException $e) {
    // Errores controlados (p. ej. no hay conexión con MySQL)
    response_error($e->getMessage(), 500);
} catch (Throwable $e) {
    error_log('[GYM+] ' . $e->getMessage());
    $detalle = config::$debug ? ' (' . $e->getMessage() . ')' : '';
    response_error('Ocurrió un error al procesar la solicitud.' . $detalle, 500);
}
