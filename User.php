<?php
/**
 * =====================================================
 * MODELO: User
 * Representa un usuario del sistema
 * =====================================================
 * 
 * SOLID APLICADO:
 * 
 * S (Single Responsibility): 
 *   Esta clase SOLO maneja la estructura y datos del usuario.
 *   NO hace: persistencia, validación compleja, envío de emails.
 * 
 * O (Open/Closed):
 *   Abierta para extensión (podemos heredar AdminUser, GuestUser)
 *   Cerrada para modificación (no necesitamos cambiar esta clase)
 * 
 * L (Liskov Substitution):
 *   AdminUser puede reemplazar a User sin romper funcionalidad
 */

class User {
    protected $id;
    protected $nombre;
    protected $email;
    protected $tipoUsuario;
    protected $fechaCreacion;
    protected $activo;

    /**
     * Constructor
     * @param array $data Datos del usuario
     */
    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->nombre = $data['nombre'] ?? '';
        $this->email = $data['email'] ?? '';
        $this->tipoUsuario = $data['tipo_usuario'] ?? 'normal';
        $this->fechaCreacion = $data['fecha_creacion'] ?? null;
        $this->activo = $data['activo'] ?? true;
    }

    // =====================================================
    // GETTERS
    // =====================================================

    public function getId() {
        return $this->id;
    }

    public function getNombre() {
        return $this->nombre;
    }

    public function getEmail() {
        return $this->email;
    }

    public function getTipoUsuario() {
        return $this->tipoUsuario;
    }

    public function getFechaCreacion() {
        return $this->fechaCreacion;
    }

    public function isActivo() {
        return $this->activo;
    }

    // =====================================================
    // SETTERS (con sanitización básica)
    // =====================================================

    public function setNombre($nombre) {
        $this->nombre = trim($nombre);
    }

    public function setEmail($email) {
        $this->email = strtolower(trim($email));
    }

    public function setTipoUsuario($tipo) {
        if (in_array($tipo, ['admin', 'normal'])) {
            $this->tipoUsuario = $tipo;
        }
    }

    public function setActivo($activo) {
        $this->activo = (bool)$activo;
    }

    // =====================================================
    // MÉTODOS DE UTILIDAD
    // =====================================================

    /**
     * Convertir el usuario a array
     * Útil para JSON y respuestas API
     */
    public function toArray() {
        return [
            'id' => $this->id,
            'nombre' => $this->nombre,
            'email' => $this->email,
            'tipo_usuario' => $this->tipoUsuario,
            'fecha_creacion' => $this->fechaCreacion,
            'activo' => $this->activo
        ];
    }

    /**
     * Verificar si el usuario es admin
     */
    public function isAdmin() {
        return $this->tipoUsuario === 'admin';
    }

    /**
     * Obtener iniciales del nombre
     */
    public function getIniciales() {
        $palabras = explode(' ', $this->nombre);
        $iniciales = '';
        
        foreach ($palabras as $palabra) {
            if (!empty($palabra)) {
                $iniciales .= strtoupper($palabra[0]);
            }
        }
        
        return substr($iniciales, 0, 2); // Máximo 2 letras
    }
}

/**
 * =====================================================
 * CLASE EXTENDIDA: AdminUser
 * =====================================================
 * 
 * SOLID - L (Liskov Substitution):
 *   AdminUser PUEDE reemplazar a User sin problemas
 *   Agrega funcionalidad pero no rompe la interfaz base
 * 
 * SOLID - O (Open/Closed):
 *   Extendemos User sin modificar su código
 */
class AdminUser extends User {
    private $permisos;

    public function __construct($data = []) {
        parent::__construct($data);
        
        // Forzar tipo admin
        $this->tipoUsuario = 'admin';
        
        // Permisos por defecto de un admin
        $this->permisos = [
            'crear_usuarios',
            'editar_usuarios',
            'eliminar_usuarios',
            'ver_reportes',
            'gestionar_roles'
        ];
    }

    /**
     * Obtener permisos del admin
     */
    public function getPermisos() {
        return $this->permisos;
    }

    /**
     * Verificar si tiene un permiso específico
     */
    public function tienePermiso($permiso) {
        return in_array($permiso, $this->permisos);
    }

    /**
     * Agregar un permiso
     */
    public function agregarPermiso($permiso) {
        if (!in_array($permiso, $this->permisos)) {
            $this->permisos[] = $permiso;
        }
    }

    /**
     * Quitar un permiso
     */
    public function quitarPermiso($permiso) {
        $this->permisos = array_diff($this->permisos, [$permiso]);
    }

    /**
     * Override toArray para incluir permisos
     */
    public function toArray() {
        $data = parent::toArray();
        $data['permisos'] = $this->permisos;
        return $data;
    }
}

/**
 * =====================================================
 * PATRÓN: FACTORY METHOD
 * Fábrica de Usuarios
 * =====================================================
 * 
 * Centraliza la creación de diferentes tipos de usuarios
 * sin que el código cliente necesite saber los detalles
 */
class UserFactory {
    /**
     * Crear un usuario según su tipo
     * 
     * @param array $data Datos del usuario
     * @return User|AdminUser Instancia del usuario apropiado
     */
    public static function create($data) {
        $tipo = $data['tipo_usuario'] ?? 'normal';
        
        switch ($tipo) {
            case 'admin':
                return new AdminUser($data);
            
            case 'normal':
            default:
                return new User($data);
        }
    }

    /**
     * Crear múltiples usuarios desde un array
     * 
     * @param array $usuarios Array de datos de usuarios
     * @return array Array de objetos User/AdminUser
     */
    public static function createMultiple($usuarios) {
        $resultado = [];
        
        foreach ($usuarios as $userData) {
            $resultado[] = self::create($userData);
        }
        
        return $resultado;
    }
}
