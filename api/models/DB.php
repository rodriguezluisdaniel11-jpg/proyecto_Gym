<?php
defined('APP_ACTIVE') or die('Access denied!');

/* Conexión a MySQL con el patrón Singleton: en toda la aplicación existe
   UNA sola instancia de DB y, por tanto, una sola conexión.
   Todas las consultas usan sentencias preparadas (protege contra inyección SQL). */
class DB {

    private static ?DB $instance = null;
    private PDO $conn;

    // Punto único de acceso a la instancia
    public static function getInstance(): DB {
        if (self::$instance === null) {
            self::$instance = new DB();
        }
        return self::$instance;
    }

    // Constructor privado: nadie puede hacer "new DB()" desde fuera
    private function __construct() {
        $dsn = 'mysql:host=' . config::$dbhost . ';dbname=' . config::$dbname . ';charset=' . config::$dbcharset;
        try {
            $this->conn = new PDO($dsn, config::$dbuser, config::$dbpass, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('[GYM+] Conexión fallida: ' . $e->getMessage());
            throw new RuntimeException('No se pudo conectar con la base de datos. Verifica que MySQL esté iniciado y que hayas importado database/gym_plus.sql.');
        }
    }

    // Evita clonar o deserializar la instancia (rompería el Singleton)
    private function __clone() {}
    public function __wakeup() {
        throw new Exception('No se puede deserializar un Singleton.');
    }

    private function run(string $sql, array $params = []): PDOStatement {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    // Ejecuta cualquier sentencia y devuelve las filas afectadas
    public function execute(string $sql, array $params = []): int {
        return $this->run($sql, $params)->rowCount();
    }

    // SELECT: devuelve todas las filas
    public function select(string $sql, array $params = []): array {
        return $this->run($sql, $params)->fetchAll();
    }

    // SELECT: devuelve una sola fila (o null si no hay)
    public function selectOne(string $sql, array $params = []): ?array {
        $row = $this->run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    // INSERT: devuelve el id autogenerado
    public function insert(string $sql, array $params = []): int {
        $this->run($sql, $params);
        return (int)$this->conn->lastInsertId();
    }

    public function update(string $sql, array $params = []): int {
        return $this->execute($sql, $params);
    }

    public function delete(string $sql, array $params = []): int {
        return $this->execute($sql, $params);
    }

    // Transacciones (varias operaciones que se guardan juntas o no se guarda ninguna)
    public function beginTransaction(): bool { return $this->conn->beginTransaction(); }
    public function commit(): bool           { return $this->conn->commit(); }
    public function rollBack(): bool         { return $this->conn->rollBack(); }
    public function inTransaction(): bool    { return $this->conn->inTransaction(); }
}
