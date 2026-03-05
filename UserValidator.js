/**
 * =====================================================
 * PATRÓN: STRATEGY (versión JavaScript)
 * UserValidator - Validador del lado del cliente
 * =====================================================
 * 
 * Este validador replica la lógica del servidor para
 * validación en el cliente (mejor UX)
 */

class UserValidator {
    constructor() {
        this.errors = [];
    }

    /**
     * Validar email
     */
    validateEmail(email) {
        this.errors = [];
        
        if (!email || email.trim() === '') {
            this.errors.push('El email es obligatorio');
            return false;
        }
        
        email = email.trim();
        
        if (email.length > 150) {
            this.errors.push('El email es demasiado largo (máx 150 caracteres)');
            return false;
        }
        
        // Validar formato básico
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            this.errors.push('El formato del email no es válido');
            return false;
        }
        
        return true;
    }

    /**
     * Validar nombre
     */
    validateNombre(nombre) {
        this.errors = [];
        
        if (!nombre || nombre.trim() === '') {
            this.errors.push('El nombre es obligatorio');
            return false;
        }
        
        nombre = nombre.trim();
        
        if (nombre.length < 3) {
            this.errors.push('El nombre debe tener al menos 3 caracteres');
            return false;
        }
        
        if (nombre.length > 100) {
            this.errors.push('El nombre no puede superar 100 caracteres');
            return false;
        }
        
        // Solo letras, espacios y acentos
        const nombreRegex = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/;
        if (!nombreRegex.test(nombre)) {
            this.errors.push('El nombre solo puede contener letras y espacios');
            return false;
        }
        
        return true;
    }

    /**
     * Obtener errores
     */
    getErrors() {
        return this.errors;
    }

    /**
     * Verificar si hay errores
     */
    hasErrors() {
        return this.errors.length > 0;
    }

    /**
     * Limpiar errores
     */
    clearErrors() {
        this.errors = [];
    }
}

console.log('✅ UserValidator.js cargado');
