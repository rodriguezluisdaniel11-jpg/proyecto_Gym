<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/Entity.php';
require_once __DIR__ . '/Ejercicio.php';

/* Una rutina de entrenamiento con sus ejercicios (relación 1 a muchos). */
class Rutina extends Entity {
    const GRUPOS  = ['Pecho', 'Espalda', 'Piernas', 'Glúteos', 'Hombros', 'Bíceps', 'Tríceps', 'Abdomen', 'Cuerpo completo'];
    const NIVELES = ['Principiante', 'Intermedio', 'Avanzado'];

    public string $nombre = '';
    public string $grupo_muscular = '';
    public string $nivel = '';
    public string $notas = '';
    public string $fecha_creacion = '';
    public array $ejercicios = [];   // arreglo de objetos Ejercicio (no es columna)

    public function getTableName(): string {
        return 'rutinas';
    }

    public function getColumns(): array {
        return ['nombre', 'grupo_muscular', 'nivel', 'notas'];
    }

    // Valida los datos del formulario y los carga en el objeto (no guarda nada todavía)
    public function cargarDesdeRequest(array $datos): void {
        $nombre = limpiar($datos['nombre'] ?? '');
        $grupo  = limpiar($datos['grupoMuscular'] ?? '');
        $nivel  = limpiar($datos['nivel'] ?? '');
        $notas  = limpiar($datos['notas'] ?? '');
        $ejercicios = $datos['ejercicios'] ?? [];

        if (mb_strlen($nombre) < 3
            || !in_array($grupo, self::GRUPOS, true)
            || !in_array($nivel, self::NIVELES, true)
            || !is_array($ejercicios) || count($ejercicios) < 1 || count($ejercicios) > 20) {
            throw new ValidationException('Completa los datos de la rutina correctamente.');
        }

        $lista = [];
        foreach ($ejercicios as $e) {
            if (!is_array($e)) {
                throw new ValidationException('Revisa los ejercicios, series y repeticiones.');
            }
            $ejercicio = new Ejercicio();
            $ejercicio->cargarDesdeRequest($e);
            $lista[] = $ejercicio;
        }

        $this->nombre = mb_substr($nombre, 0, 70);
        $this->grupo_muscular = $grupo;
        $this->nivel = $nivel;
        $this->notas = mb_substr($notas, 0, 300);
        $this->ejercicios = $lista;
    }

    // Guarda la rutina y reemplaza sus ejercicios, todo dentro de una transacción
    public function guardarConEjercicios(): void {
        $db = DB::getInstance();
        $db->beginTransaction();
        try {
            $this->save();
            (new Ejercicio())->removeBy('rutina_id = ?', [$this->id]);
            foreach ($this->ejercicios as $ejercicio) {
                $ejercicio->id = 0;
                $ejercicio->rutina_id = $this->id;
                $ejercicio->save();
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    public function cargarEjercicios(): void {
        $this->ejercicios = (new Ejercicio())->getAllBy('rutina_id = ?', [$this->id], 'id ASC');
    }

    // Lista todas las rutinas con sus ejercicios usando solo 2 consultas
    public static function listarConEjercicios(): array {
        $rutinas = (new Rutina())->getAll();
        $porRutina = [];
        foreach ((new Ejercicio())->getAll('id ASC') as $ejercicio) {
            $porRutina[$ejercicio->rutina_id][] = $ejercicio;
        }
        foreach ($rutinas as $rutina) {
            $rutina->ejercicios = $porRutina[$rutina->id] ?? [];
        }
        return $rutinas;
    }

    // Formato JSON que consume el frontend
    public function toArray(): array {
        return [
            'id'            => $this->id,
            'nombre'        => $this->nombre,
            'grupoMuscular' => $this->grupo_muscular,
            'nivel'         => $this->nivel,
            'notas'         => $this->notas,
            'fecha'         => $this->fecha_creacion,
            'ejercicios'    => array_map(function ($e) { return $e->toArray(); }, $this->ejercicios),
        ];
    }
}
