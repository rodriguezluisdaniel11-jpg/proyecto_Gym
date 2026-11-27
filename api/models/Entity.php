<?php
defined('APP_ACTIVE') or die('Access denied!');
require_once __DIR__ . '/DB.php';

/* Clase base de todos los modelos. Cada modelo hijo solo indica su tabla y sus
   columnas; el CRUD (getById, getAll, save, remove...) se hereda de aquí. */
abstract class Entity {

    public int $id = 0;

    // Nombre de la tabla en MySQL
    abstract public function getTableName(): string;

    // Columnas que se guardan en INSERT/UPDATE (sin id ni fechas automáticas).
    // Cada columna debe tener una propiedad pública con el mismo nombre.
    abstract public function getColumns(): array;

    public function __construct($id = null) {
        if ($id !== null && (int)$id > 0) {
            $this->getById((int)$id);
        }
    }

    // ¿El objeto corresponde a un registro existente en la BD?
    public function isInit(): bool {
        return $this->id > 0;
    }

    public function toArray(): array {
        $data = ['id' => $this->id];
        foreach ($this->getColumns() as $columna) {
            $data[$columna] = $this->$columna;
        }
        return $data;
    }

    // Copia los valores de una fila de la BD a las propiedades del objeto
    protected function fromArray(array $data): void {
        foreach ($data as $key => $value) {
            if ($value !== null && property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }

    /* ---------- LEER ---------- */

    public function getById($id): bool {
        return $this->getBy('id = ?', [(int)$id]);
    }

    // Carga el primer registro que cumpla la condición. Los valores van en $params.
    public function getBy(string $where, array $params = []): bool {
        $sql = 'SELECT * FROM ' . $this->getTableName() . " WHERE $where LIMIT 1";
        $row = DB::getInstance()->selectOne($sql, $params);
        if ($row === null) {
            return false;
        }
        $this->fromArray($row);
        return true;
    }

    public function getAll(string $order = 'id DESC'): array {
        return $this->getAllBy('1 = 1', [], $order);
    }

    // Devuelve un arreglo de objetos del mismo tipo
    public function getAllBy(string $where, array $params = [], string $order = 'id DESC'): array {
        $sql = 'SELECT * FROM ' . $this->getTableName() . " WHERE $where ORDER BY $order";
        $objs = [];
        foreach (DB::getInstance()->select($sql, $params) as $row) {
            $obj = new static();
            $obj->fromArray($row);
            $objs[] = $obj;
        }
        return $objs;
    }

    /* ---------- GUARDAR (INSERT si es nuevo, UPDATE si ya existe) ---------- */

    public function save(): bool {
        $db = DB::getInstance();
        $tabla = $this->getTableName();
        $columnas = $this->getColumns();
        $valores = [];
        foreach ($columnas as $columna) {
            $valores[] = $this->$columna;
        }

        if ($this->isInit()) {
            $set = implode(', ', array_map(function ($c) { return "$c = ?"; }, $columnas));
            $valores[] = $this->id;
            $db->update("UPDATE $tabla SET $set WHERE id = ?", $valores);
            return true;
        }

        $marcas = implode(', ', array_fill(0, count($columnas), '?'));
        $this->id = $db->insert("INSERT INTO $tabla (" . implode(', ', $columnas) . ") VALUES ($marcas)", $valores);
        return $this->id > 0;
    }

    /* ---------- ELIMINAR ---------- */

    public function remove(): bool {
        if (!$this->isInit()) {
            return false;
        }
        return $this->removeBy('id = ?', [$this->id]) > 0;
    }

    public function removeBy(string $where, array $params = []): int {
        return DB::getInstance()->delete('DELETE FROM ' . $this->getTableName() . " WHERE $where", $params);
    }
}
