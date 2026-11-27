<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/Entity.php';

/* Inscripción de un cliente a un plan del gimnasio. */
class Inscripcion extends Entity {
    const PLANES = ['Plan Black', 'Plan Fit', 'Plan Smart'];

    public string $nombre = '';
    public string $telefono = '';
    public string $correo = '';
    public string $plan = '';
    public string $horario = '';
    public string $objetivo = '';
    public string $comentarios = '';
    public string $fecha_inscripcion = '';

    public function getTableName(): string {
        return 'inscripciones';
    }

    public function getColumns(): array {
        return ['nombre', 'telefono', 'correo', 'plan', 'horario', 'objetivo', 'comentarios'];
    }

    public function cargarDesdeRequest(array $datos): void {
        $nombre      = limpiar($datos['nombre'] ?? '');
        $telefono    = limpiar($datos['telefono'] ?? '');
        $correo      = limpiar($datos['correo'] ?? '');
        $plan        = limpiar($datos['plan'] ?? '');
        $horario     = limpiar($datos['horario'] ?? '');
        $objetivo    = limpiar($datos['objetivo'] ?? '');
        $comentarios = limpiar($datos['comentarios'] ?? '');
        $digitos = solo_digitos($telefono);

        if (mb_strlen($nombre) < 3
            || strlen($digitos) < 10 || strlen($digitos) > 15
            || !filter_var($correo, FILTER_VALIDATE_EMAIL)
            || !in_array($plan, self::PLANES, true)
            || $horario === '' || $objetivo === '') {
            throw new ValidationException('Revisa los datos del formulario e inténtalo de nuevo.');
        }

        $this->nombre      = mb_substr($nombre, 0, 80);
        $this->telefono    = mb_substr($telefono, 0, 20);
        $this->correo      = mb_substr($correo, 0, 100);
        $this->plan        = $plan;
        $this->horario     = mb_substr($horario, 0, 60);
        $this->objetivo    = mb_substr($objetivo, 0, 60);
        $this->comentarios = mb_substr($comentarios, 0, 400);
    }

    public function toArray(): array {
        $data = parent::toArray();
        $data['fecha'] = $this->fecha_inscripcion;
        return $data;
    }
}
