<?php
require_once __DIR__ . '/conexion.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') responder(['message' => 'Método no permitido.'], 405);
$datos = obtener_json();
$nombre = limpiar($datos['nombre'] ?? '');
$telefono = limpiar($datos['telefono'] ?? '');
$correo = limpiar($datos['correo'] ?? '');
$plan = limpiar($datos['plan'] ?? '');
$horario = limpiar($datos['horario'] ?? '');
$objetivo = limpiar($datos['objetivo'] ?? '');
$comentarios = limpiar($datos['comentarios'] ?? '');
$planes = ['Plan Black', 'Plan Fit', 'Plan Smart'];
$digitos = preg_replace('/\D/', '', $telefono);
if (mb_strlen($nombre) < 3 || strlen($digitos) < 10 || strlen($digitos) > 15 || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($plan, $planes, true) || $horario === '' || $objetivo === '') {
    responder(['message' => 'Revisa los datos del formulario e inténtalo de nuevo.'], 400);
}
try {
    $stmt = $pdo->prepare('INSERT INTO inscripciones (nombre, telefono, correo, plan, horario, objetivo, comentarios) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([mb_substr($nombre, 0, 80), mb_substr($telefono, 0, 20), mb_substr($correo, 0, 100), $plan, mb_substr($horario, 0, 60), mb_substr($objetivo, 0, 60), mb_substr($comentarios, 0, 400)]);
    responder(['ok' => true, 'message' => 'Inscripción registrada.']);
} catch (PDOException $e) {
    responder(['message' => 'No pudimos guardar tu inscripción. Inténtalo nuevamente.'], 500);
}
