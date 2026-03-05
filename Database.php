<?php
/**
 * =====================================================
 * PATRÓN: SINGLETON
 * Clase Database - Conexión única a la base de datos
 * =====================================================
 * 
 * SOLID - S (Single Responsibility): 
 *   Solo maneja la conexión a la base de datos
 * 
 * El patrón Singleton garantiza que solo exista una
 * instancia de la conexión a la BD en toda la aplicación
 */

class Database {
    // Instancia única de la clase (estática y privada)
    private static $instance = null;
    
    // Objeto de conexión PDO
    private $connection;
    
    // Configuración de la base de datos
    private $host = 'localhost';
    private $database = 'sistema_usuarios';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';

    /**
     * Constructor privado
     * Nadie fuera de esta clase puede hacer new Database()
     */
    private function __construct() {
        $dsn = "mysql:host={$this->host};dbname={$this->database};charset={$this->charset}";
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$this->charset}"
        ];
        
        try {
            $this->connection = new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // En producción, no mostrar el error real por seguridad
            error_log("Error de conexión: " . $e->getMessage());
            throw new Exception("Error al conectar con la base de datos");
        }
    }

    /**
     * Prevenir la clonación del objeto
     * Esto mantiene la unicidad de la instancia
     */
    private function __clone() {
        // No hacer nada - previene $obj2 = clone $obj1;
    }

    /**
     * Prevenir la deserialización
     * Evita crear otra instancia mediante unserialize()
     */
    public function __wakeup() {
        throw new Exception("No se puede deserializar un Singleton");
    }

    /**
     * Método público para obtener la instancia única
     * Este es el ÚNICO punto de acceso a la clase
     * 
     * @return Database Instancia única de Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Obtener la conexión PDO
     * 
     * @return PDO Objeto de conexión
     */
    public function getConnection() {
        return $this->connection;
    }

    /**
     * Método auxiliar para ejecutar consultas preparadas
     * 
     * @param string $sql Consulta SQL
     * @param array $params Parámetros para la consulta
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Error en query: " . $e->getMessage());
            throw new Exception("Error al ejecutar la consulta");
        }
    }

    /**
     * Obtener el último ID insertado
     * 
     * @return string ID del último registro insertado
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }

    /**
     * Iniciar una transacción
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }

    /**
     * Confirmar una transacción
     */
    public function commit() {
        return $this->connection->commit();
    }

    /**
     * Revertir una transacción
     */
    public function rollback() {
        return $this->connection->rollback();
    }
}
