<?php
/**
 * =====================================================
 * PATRÓN: STRATEGY + OBSERVER
 * Sistema de Notificaciones
 * =====================================================
 * 
 * STRATEGY: Diferentes estrategias de envío (Email, SMS, Push)
 * OBSERVER: Notificar a múltiples observadores cuando algo cambia
 */

/**
 * =====================================================
 * PATRÓN STRATEGY
 * =====================================================
 */

/**
 * Interfaz común para todas las estrategias de notificación
 * 
 * SOLID - D (Dependency Inversion):
 *   Dependemos de la abstracción (interfaz), no de clases concretas
 */
interface NotificationStrategy {
    public function send($destinatario, $mensaje);
    public function getNombre();
}

/**
 * Estrategia: Notificación por Email
 */
class EmailNotification implements NotificationStrategy {
    public function send($destinatario, $mensaje) {
        // En producción, aquí iría la integración real con un servicio de email
        // Por ejemplo: PHPMailer, SendGrid, etc.
        
        $resultado = [
            'tipo' => 'email',
            'destinatario' => $destinatario,
            'mensaje' => $mensaje,
            'timestamp' => date('Y-m-d H:i:s'),
            'enviado' => true
        ];
        
        // Simular envío
        error_log("📧 Email enviado a {$destinatario}: {$mensaje}");
        
        return $resultado;
    }
    
    public function getNombre() {
        return 'Email';
    }
}

/**
 * Estrategia: Notificación por SMS
 */
class SMSNotification implements NotificationStrategy {
    public function send($destinatario, $mensaje) {
        // En producción: integración con Twilio, Nexmo, etc.
        
        // Validar formato de teléfono
        $telefono = preg_replace('/[^0-9+]/', '', $destinatario);
        
        $resultado = [
            'tipo' => 'sms',
            'destinatario' => $telefono,
            'mensaje' => substr($mensaje, 0, 160), // SMS límite 160 caracteres
            'timestamp' => date('Y-m-d H:i:s'),
            'enviado' => true
        ];
        
        error_log("📱 SMS enviado a {$telefono}: {$mensaje}");
        
        return $resultado;
    }
    
    public function getNombre() {
        return 'SMS';
    }
}

/**
 * Estrategia: Notificación Push
 */
class PushNotification implements NotificationStrategy {
    public function send($destinatario, $mensaje) {
        // En producción: Firebase Cloud Messaging, OneSignal, etc.
        
        $resultado = [
            'tipo' => 'push',
            'destinatario' => $destinatario,
            'mensaje' => $mensaje,
            'timestamp' => date('Y-m-d H:i:s'),
            'enviado' => true
        ];
        
        error_log("🔔 Push enviada a {$destinatario}: {$mensaje}");
        
        return $resultado;
    }
    
    public function getNombre() {
        return 'Push';
    }
}

/**
 * =====================================================
 * PATRÓN: FACTORY para crear estrategias
 * =====================================================
 */
class NotificationFactory {
    /**
     * Crear estrategia de notificación según el tipo
     * 
     * @param string $tipo Tipo de notificación (email, sms, push)
     * @return NotificationStrategy Estrategia de notificación
     */
    public static function create($tipo) {
        switch (strtolower($tipo)) {
            case 'email':
                return new EmailNotification();
            
            case 'sms':
                return new SMSNotification();
            
            case 'push':
                return new PushNotification();
            
            default:
                throw new Exception("Tipo de notificación '{$tipo}' no soportado");
        }
    }
}

/**
 * =====================================================
 * PATRÓN OBSERVER
 * =====================================================
 */

/**
 * Interfaz para observadores
 */
interface Observer {
    public function update($evento, $data);
}

/**
 * Observador que registra en base de datos
 */
class DatabaseLogger implements Observer {
    private $db;
    
    public function __construct() {
        require_once __DIR__ . '/../config/Database.php';
        $this->db = Database::getInstance();
    }
    
    public function update($evento, $data) {
        // Registrar en la tabla logs_notificaciones
        if ($evento === 'notification_sent') {
            $sql = "INSERT INTO logs_notificaciones 
                    (usuario_id, tipo_notificacion, mensaje, enviado) 
                    VALUES (?, ?, ?, ?)";
            
            try {
                $this->db->query($sql, [
                    $data['usuario_id'] ?? 0,
                    $data['tipo'] ?? 'email',
                    $data['mensaje'] ?? '',
                    $data['enviado'] ?? false
                ]);
                
                error_log("✓ Notificación registrada en BD");
            } catch (Exception $e) {
                error_log("✗ Error al registrar en BD: " . $e->getMessage());
            }
        }
    }
}

/**
 * Observador que registra en archivo de log
 */
class FileLogger implements Observer {
    private $logFile;
    
    public function __construct($logFile = 'notifications.log') {
        $this->logFile = __DIR__ . '/../../logs/' . $logFile;
        
        // Crear directorio si no existe
        $dir = dirname($this->logFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
    }
    
    public function update($evento, $data) {
        if ($evento === 'notification_sent') {
            $timestamp = date('Y-m-d H:i:s');
            $tipo = $data['tipo'] ?? 'unknown';
            $destinatario = $data['destinatario'] ?? 'unknown';
            $mensaje = $data['mensaje'] ?? '';
            
            $logMessage = "[{$timestamp}] {$tipo} -> {$destinatario}: {$mensaje}\n";
            
            file_put_contents($this->logFile, $logMessage, FILE_APPEND);
        }
    }
}

/**
 * =====================================================
 * CLASE PRINCIPAL: NotificationManager
 * Combina Strategy y Observer
 * =====================================================
 */
class NotificationManager {
    private $strategy;
    private $observers = [];
    
    /**
     * Constructor
     * 
     * @param NotificationStrategy $strategy Estrategia inicial
     */
    public function __construct(NotificationStrategy $strategy = null) {
        $this->strategy = $strategy ?? new EmailNotification();
    }
    
    /**
     * Cambiar la estrategia de notificación
     * Demuestra el patrón Strategy en acción
     */
    public function setStrategy(NotificationStrategy $strategy) {
        $this->strategy = $strategy;
    }
    
    /**
     * Agregar un observador
     * Patrón Observer: suscribir
     */
    public function addObserver(Observer $observer) {
        $this->observers[] = $observer;
    }
    
    /**
     * Notificar a todos los observadores
     * Patrón Observer: notificar
     */
    private function notifyObservers($evento, $data) {
        foreach ($this->observers as $observer) {
            $observer->update($evento, $data);
        }
    }
    
    /**
     * Enviar notificación usando la estrategia actual
     * 
     * @param string $destinatario Destinatario
     * @param string $mensaje Mensaje a enviar
     * @param int $usuarioId ID del usuario (opcional, para logging)
     * @return array Resultado del envío
     */
    public function notify($destinatario, $mensaje, $usuarioId = null) {
        // Enviar usando la estrategia actual
        $resultado = $this->strategy->send($destinatario, $mensaje);
        
        // Agregar información adicional
        $resultado['usuario_id'] = $usuarioId;
        
        // Notificar a los observadores
        $this->notifyObservers('notification_sent', $resultado);
        
        return $resultado;
    }
    
    /**
     * Enviar notificación a múltiples destinatarios
     */
    public function notifyMultiple($destinatarios, $mensaje, $usuarioId = null) {
        $resultados = [];
        
        foreach ($destinatarios as $destinatario) {
            $resultados[] = $this->notify($destinatario, $mensaje, $usuarioId);
        }
        
        return $resultados;
    }
    
    /**
     * Obtener el nombre de la estrategia actual
     */
    public function getCurrentStrategy() {
        return $this->strategy->getNombre();
    }
}

/**
 * =====================================================
 * EJEMPLO DE USO
 * =====================================================
 */

/*
// Crear manager con estrategia Email
$manager = new NotificationManager(new EmailNotification());

// Agregar observadores
$manager->addObserver(new DatabaseLogger());
$manager->addObserver(new FileLogger());

// Enviar notificación por Email
$manager->notify('usuario@email.com', 'Bienvenido al sistema', 1);

// Cambiar a estrategia SMS
$manager->setStrategy(new SMSNotification());
$manager->notify('+573001234567', 'Código de verificación: 1234', 1);

// Cambiar a estrategia Push
$manager->setStrategy(new PushNotification());
$manager->notify('device_token_123', 'Tienes un nuevo mensaje', 1);

// Usando Factory para crear estrategias
$emailStrategy = NotificationFactory::create('email');
$manager->setStrategy($emailStrategy);
*/
