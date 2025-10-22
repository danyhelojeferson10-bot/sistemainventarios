<?php
/**
 * Clase Database
 * Maneja la conexión y operaciones con la base de datos
 */

class Database {
    private static $instance = null;
    private $connection;
    
    public function __construct() {
        $this->connect();
    }
    
    /**
     * Singleton pattern para la conexión
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Establece la conexión a la base de datos
     */
    private function connect() {
        try {
            $config = CONFIG['database'];
            $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['database']};charset={$config['charset']}";

            $this->connection = new PDO($dsn, $config['username'], $config['password'], $config['options']);

            // Configurar timezone de MySQL para que coincida con PHP
            // Esto evita el desfase de horas entre PHP y MySQL
            $timezone = date_default_timezone_get();
            $offset = (new DateTime('now', new DateTimeZone($timezone)))->format('P');
            $this->connection->exec("SET time_zone = '$offset'");

        } catch (PDOException $e) {
            error_log('Error de conexión a la base de datos: ' . $e->getMessage());
            throw new Exception('No se pudo conectar a la base de datos');
        }
    }
    
    /**
     * Obtiene la conexión PDO
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Prepara una consulta
     */
    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }
    
    /**
     * Ejecuta una consulta directa
     */
    public function query($sql) {
        return $this->connection->query($sql);
    }
    
    /**
     * Obtiene el último ID insertado
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Inicia una transacción
     */
    public function beginTransaction() {
        error_log('Database@beginTransaction - Iniciando transacción...');
        $inTransaction = $this->connection->inTransaction();
        error_log('Database@beginTransaction - Ya en transacción: ' . ($inTransaction ? 'SÍ' : 'NO'));

        if ($inTransaction) {
            error_log('Database@beginTransaction - WARNING: Ya existe una transacción activa');
            return false;
        }

        $result = $this->connection->beginTransaction();
        error_log('Database@beginTransaction - Resultado: ' . ($result ? 'TRUE' : 'FALSE'));
        return $result;
    }

    /**
     * Confirma una transacción
     */
    public function commit() {
        error_log('Database@commit - Confirmando transacción...');
        $inTransaction = $this->connection->inTransaction();
        error_log('Database@commit - En transacción: ' . ($inTransaction ? 'SÍ' : 'NO'));

        if (!$inTransaction) {
            error_log('Database@commit - WARNING: No hay transacción activa para confirmar');
            return false;
        }

        $result = $this->connection->commit();
        error_log('Database@commit - Resultado: ' . ($result ? 'TRUE' : 'FALSE'));
        return $result;
    }

    /**
     * Revierte una transacción
     */
    public function rollback() {
        error_log('Database@rollback - Revirtiendo transacción...');
        $inTransaction = $this->connection->inTransaction();
        error_log('Database@rollback - En transacción: ' . ($inTransaction ? 'SÍ' : 'NO'));

        if (!$inTransaction) {
            error_log('Database@rollback - WARNING: No hay transacción activa para revertir');
            return false;
        }

        $result = $this->connection->rollBack();
        error_log('Database@rollback - Resultado: ' . ($result ? 'TRUE' : 'FALSE'));
        return $result;
    }
    
    /**
     * Ejecuta una consulta con parámetros
     */
    public function execute($sql, $params = []) {
        $stmt = $this->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Obtiene una sola fila
     */
    public function fetchOne($sql, $params = []) {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    /**
     * Obtiene todas las filas
     */
    public function fetchAll($sql, $params = []) {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * Cuenta registros
     */
    public function count($sql, $params = []) {
        $stmt = $this->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
    
    /**
     * Verifica si existe un registro
     */
    public function exists($table, $column, $value) {
        $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
        return $this->count($sql, [$value]) > 0;
    }
    
    /**
     * Inserta un registro
     */
    public function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_fill(0, count($data), '?'));

        $sql = "INSERT INTO {$table} ({$columns}) VALUES ({$placeholders})";

        error_log("Database@insert - SQL: $sql");
        error_log("Database@insert - Valores: " . print_r(array_values($data), true));

        $stmt = $this->prepare($sql);

        return $stmt->execute(array_values($data));
    }
    
    /**
     * Actualiza un registro
     */
    public function update($table, $data, $condition, $conditionParams = []) {
        // Construir SET clause con placeholders posicionales
        $set = [];
        foreach ($data as $column => $value) {
            $set[] = "{$column} = ?";
        }
        $setClause = implode(', ', $set);

        // Combinar valores: primero los del SET, luego los de la condición
        $allParams = array_merge(array_values($data), $conditionParams);

        $sql = "UPDATE {$table} SET {$setClause} WHERE {$condition}";

        error_log("Database@update - SQL: $sql");
        error_log("Database@update - Valores: " . print_r($allParams, true));

        $stmt = $this->prepare($sql);

        return $stmt->execute($allParams);
    }
    
    /**
     * Elimina un registro
     */
    public function delete($table, $condition, $params = []) {
        $sql = "DELETE FROM {$table} WHERE {$condition}";
        $stmt = $this->prepare($sql);
        
        return $stmt->execute($params);
    }
}