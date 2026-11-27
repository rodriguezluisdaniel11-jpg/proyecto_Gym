<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/Entity.php';

/* Un ejercicio pertenece a una rutina (rutina_id). */
class Ejercicio extends Entity {
    public int $rutina_id = 0;
    public string $nombre = '';
    public int $series = 1;
    public string $repeticiones = '';

    public function getTableName(): string {
        return 'ejercicios';
    }

    public function getColumns(): array {
        return ['rutina_id', 'nombre', 'series', 'repeticiones'];
    }

    // Valida y carga los datos de un ejercicio recibidos del formulario
    public function cargarDesdeRequest(array $datos): void {
        $nombre = limpiar($datos['nombre'] ?? '');
        $series = filter_var($datos['series'] ?? null, FILTER_VALIDATE_INT);
        $repeticiones = limpiar($datos['repeticiones'] ?? '');

        if (mb_strlen($nombre) < 2 || !$series || $series < 1 || $series > 20 || $repeticiones === '') {
            throw new ValidationException('Revisa los ejercicios, series y repeticiones.');
        }
        $this->nombre = mb_substr($nombre, 0, 80);
        $this->series = $series;
        $this->repeticiones = mb_substr($repeticiones, 0, 20);
    }

    public function toArray(): array {
        return [
            'nombre'       => $this->nombre,
            'series'       => $this->series,
            'repeticiones' => $this->repeticiones,
        ];
    }
}
