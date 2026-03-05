/**
 * =====================================================
 * PATRÓN: STRATEGY (versión JavaScript)
 * NotificationStrategy - Diferentes tipos de notificaciones
 * =====================================================
 * 
 * Este patrón permite cambiar el algoritmo de notificación
 * en tiempo de ejecución
 */

/**
 * Clase base para estrategias de notificación
 */
class NotificationStrategy {
    send(message) {
        throw new Error('Método send() debe ser implementado');
    }
    
    getName() {
        throw new Error('Método getName() debe ser implementado');
    }
}

/**
 * Estrategia: Notificación Toast (en pantalla)
 */
class ToastNotification extends NotificationStrategy {
    send(message) {
        // Crear elemento toast
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.textContent = message;
        
        // Estilos inline
        Object.assign(toast.style, {
            position: 'fixed',
            bottom: '20px',
            right: '20px',
            background: '#10b981',
            color: 'white',
            padding: '1rem 1.5rem',
            borderRadius: '8px',
            boxShadow: '0 10px 15px -3px rgba(0, 0, 0, 0.1)',
            zIndex: '10000',
            animation: 'slideInRight 0.3s ease'
        });
        
        document.body.appendChild(toast);
        
        // Remover después de 3 segundos
        setTimeout(() => {
            toast.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3000);
        
        return { tipo: 'toast', enviado: true };
    }
    
    getName() {
        return 'Toast';
    }
}

/**
 * Estrategia: Notificación por Console (para desarrollo)
 */
class ConsoleNotification extends NotificationStrategy {
    send(message) {
        console.log(`📬 Notificación: ${message}`);
        return { tipo: 'console', enviado: true };
    }
    
    getName() {
        return 'Console';
    }
}

/**
 * Estrategia: Notificación Alert (simple)
 */
class AlertNotification extends NotificationStrategy {
    send(message) {
        alert(message);
        return { tipo: 'alert', enviado: true };
    }
    
    getName() {
        return 'Alert';
    }
}

/**
 * =====================================================
 * GESTOR DE NOTIFICACIONES
 * Usa el patrón Strategy
 * =====================================================
 */
class NotificationManager {
    constructor(strategy = null) {
        this.strategy = strategy || new ToastNotification();
    }
    
    /**
     * Cambiar estrategia en tiempo de ejecución
     */
    setStrategy(strategy) {
        this.strategy = strategy;
    }
    
    /**
     * Enviar notificación usando la estrategia actual
     */
    notify(message) {
        return this.strategy.send(message);
    }
    
    /**
     * Obtener nombre de la estrategia actual
     */
    getCurrentStrategy() {
        return this.strategy.getName();
    }
}

// Agregar estilos de animación
const notificationStyles = document.createElement('style');
notificationStyles.textContent = `
    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(notificationStyles);

console.log('✅ NotificationStrategy.js cargado');
