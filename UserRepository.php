<?php
/**
 * =====================================================
 * PATRÓN: REPOSITORY
 * UserRepository - Capa de acceso a datos
 * =====================================================
 * 
 * SOLID - S (Single Responsibility):
 *   Solo se encarga de la persistencia de usuarios
 * 
 * SOLID - D (Dependency Inversion):
 *   Depende de la abstracción Database, no de MySQL directamente
 */

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/User.php';

class UserRepository {
    private $db;
    private $table = 'usuarios';

    /**
     * Constructor
     * Inyección de dependencias (SOLID - D)
     */
    public function __construct() {
        // Usar el Singleton de Database
        $this->db = Database::getInstance();
    }

    /**
     * Crear un nuevo usuario
     * 
     * @param User $user Usuario a crear
     * @return int ID del usuario creado
     */
    public function create(User $user) {
        $sql = "INSERT INTO {$this->table} (nombre, email, tipo_usuario, activo) 
                VALUES (?, ?, ?, ?)";
        
        $params = [
            $user->getNombre(),
            $user->getEmail(),
            $user->getTipoUsuario(),
            $user->isActivo() ? 1 : 0
        ];
        
        $this->db->query($sql, $params);
        
        return (int) $this->db->lastInsertId();
    }

    /**
     * Encontrar un usuario por ID
     * 
     * @param int $id ID del usuario
     * @return User|null Usuario encontrado o null
     */
    public function findById($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = ? LIMIT 1";
        
        $stmt = $this->db->query($sql, [$id]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        // Usar Factory para crear el tipo correcto de usuario
        return UserFactory::create($data);
    }

    /**
     * Encontrar un usuario por email
     * 
     * @param string $email Email del usuario
     * @return User|null Usuario encontrado o null
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM {$this->table} WHERE email = ? LIMIT 1";
        
        $stmt = $this->db->query($sql, [$email]);
        $data = $stmt->fetch();
        
        if (!$data) {
            return null;
        }
        
        return UserFactory::create($data);
    }

    /**
     * Obtener todos los usuarios
     * 
     * @param array $filtros Filtros opcionales
     * @return array Array de objetos User
     */
    public function findAll($filtros = []) {
        $sql = "SELECT * FROM {$this->table} WHERE 1=1";
        $params = [];
        
        // Filtro por tipo
        if (isset($filtros['tipo_usuario'])) {
            $sql .= " AND tipo_usuario = ?";
            $params[] = $filtros['tipo_usuario'];
        }
        
        // Filtro por activo
        if (isset($filtros['activo'])) {
            $sql .= " AND activo = ?";
            $params[] = $filtros['activo'] ? 1 : 0;
        }
        
        // Búsqueda por nombre o email
        if (isset($filtros['busqueda'])) {
            $sql .= " AND (nombre LIKE ? OR email LIKE ?)";
            $busqueda = "%{$filtros['busqueda']}%";
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        // Ordenamiento
        $orden = $filtros['orden'] ?? 'id';
        $direccion = $filtros['direccion'] ?? 'ASC';
        $sql .= " ORDER BY {$orden} {$direccion}";
        
        // Paginación
        if (isset($filtros['limite'])) {
            $sql .= " LIMIT ?";
            $params[] = (int) $filtros['limite'];
            
            if (isset($filtros['offset'])) {
                $sql .= " OFFSET ?";
                $params[] = (int) $filtros['offset'];
            }
        }
        
        $stmt = $this->db->query($sql, $params);
        $resultados = $stmt->fetchAll();
        
        // Convertir a objetos User usando Factory
        return UserFactory::createMultiple($resultados);
    }

    /**
     * Actualizar un usuario
     * 
     * @param User $user Usuario a actualizar
     * @return bool True si se actualizó
     */
    public function update(User $user) {
        $sql = "UPDATE {$this->table} 
                SET nombre = ?, 
                    email = ?, 
                    tipo_usuario = ?, 
                    activo = ?
                WHERE id = ?";
        
        $params = [
            $user->getNombre(),
            $user->getEmail(),
            $user->getTipoUsuario(),
            $user->isActivo() ? 1 : 0,
            $user->getId()
        ];
        
        $stmt = $this->db->query($sql, $params);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Eliminar un usuario (soft delete)
     * 
     * @param int $id ID del usuario
     * @return bool True si se eliminó
     */
    public function delete($id) {
        // Soft delete - marcar como inactivo
        $sql = "UPDATE {$this->table} SET activo = 0 WHERE id = ?";
        
        $stmt = $this->db->query($sql, [$id]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Eliminar permanentemente un usuario
     * 
     * @param int $id ID del usuario
     * @return bool True si se eliminó
     */
    public function forceDelete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = ?";
        
        $stmt = $this->db->query($sql, [$id]);
        
        return $stmt->rowCount() > 0;
    }

    /**
     * Verificar si un email ya existe
     * 
     * @param string $email Email a verificar
     * @param int $excludeId ID a excluir (para updates)
     * @return bool True si existe
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = ?";
        $params = [$email];
        
        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->query($sql, $params);
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }

    /**
     * Contar usuarios
     * 
     * @param array $filtros Filtros opcionales
     * @return int Cantidad de usuarios
     */
    public function count($filtros = []) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE 1=1";
        $params = [];
        
        if (isset($filtros['tipo_usuario'])) {
            $sql .= " AND tipo_usuario = ?";
            $params[] = $filtros['tipo_usuario'];
        }
        
        if (isset($filtros['activo'])) {
            $sql .= " AND activo = ?";
            $params[] = $filtros['activo'] ? 1 : 0;
        }
        
        $stmt = $this->db->query($sql, $params);
        $result = $stmt->fetch();
        
        return (int) $result['count'];
    }

    /**
     * Obtener estadísticas de usuarios
     * 
     * @return array Estadísticas
     */
    public function getStatistics() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN tipo_usuario = 'admin' THEN 1 ELSE 0 END) as admins,
                    SUM(CASE WHEN tipo_usuario = 'normal' THEN 1 ELSE 0 END) as normales,
                    SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
                    SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
                FROM {$this->table}";
        
        $stmt = $this->db->query($sql);
        
        return $stmt->fetch();
    }
}
