<?php
// Configuración de conexión para XAMPP / MySQL.
header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$db   = 'gym_plus';
$user = 'root';
$pass = ''; // En XAMPP normalmente root no tiene contraseña por defecto.
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'No se pudo conectar con la base de datos. Verifica que MySQL esté iniciado y que hayas importado database/gym_plus.sql.']);
    exit;
}

function responder($datos, int $codigo = 200): void {
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function obtener_json(): array {
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

function limpiar($valor): string {
    return is_string($valor) ? trim($valor) : '';
}
