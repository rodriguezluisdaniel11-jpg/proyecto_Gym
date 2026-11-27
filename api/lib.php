<?php
defined('APP_ACTIVE') or die('Access denied!');

/* Error de validación de datos del usuario (se responde con HTTP 400). */
class ValidationException extends Exception {}

/* ---------- Respuestas JSON ---------- */
function response_json($obj, int $statusCode = 200): void {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($statusCode);
    print json_encode($obj, JSON_UNESCAPED_UNICODE);
}

function response_error(string $message, int $statusCode = 400): void {
    response_json(['message' => $message], $statusCode);
    exit;
}

/* ---------- Validación del método HTTP ---------- */
function check_method(string $method): void {
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        response_error('Método no permitido.', 405);
    }
}
function is_method_get()    { check_method('GET'); }
function is_method_post()   { check_method('POST'); }
function is_method_put()    { check_method('PUT'); }
function is_method_delete() { check_method('DELETE'); }

/* ---------- Utilidades para leer datos ---------- */
function request_body(): array {
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

/* Datos de la petición: JSON (fetch con application/json) o formulario (FormData con archivos) */
function datos_request(): array {
    $tipo = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($tipo, 'multipart/form-data') !== false || stripos($tipo, 'application/x-www-form-urlencoded') !== false) {
        return $_POST;
    }
    return request_body();
}

function limpiar($valor): string {
    return is_string($valor) ? trim($valor) : '';
}

function solo_digitos(string $valor): string {
    return preg_replace('/\D/', '', $valor);
}
