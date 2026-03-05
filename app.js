/**
 * =====================================================
 * APP.JS - Lógica Principal del Frontend
 * Sistema de Gestión de Usuarios
 * =====================================================
 * 
 * Este archivo demuestra el uso de patrones de diseño
 * en el lado del cliente (JavaScript)
 */

// ===== CONFIGURACIÓN =====
const API_URL = 'php/api/';

// ===== ESTADO DE LA APLICACIÓN =====
let usuarios = [];
let usuarioEnEdicion = null;

// ===== INICIALIZACIÓN =====
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Sistema de Usuarios iniciado');
    
    // Configurar formulario
    document.getElementById('user-form').addEventListener('submit', handleSubmit);
    
    // Cargar usuarios inicial
    loadUsers();
});

// =====================================================
// OPERACIONES CRUD
// =====================================================

/**
 * Cargar lista de usuarios desde la API
 */
async function loadUsers() {
    showLoading(true);
    
    try {
        // Construir URL con filtros
        const params = new URLSearchParams();
        
        const busqueda = document.getElementById('filter-search').value;
        if (busqueda) params.append('busqueda', busqueda);
        
        const tipo = document.getElementById('filter-tipo').value;
        if (tipo) params.append('tipo_usuario', tipo);
        
        const activo = document.getElementById('filter-activo').value;
        if (activo) params.append('activo', activo);
        
        params.append('orden', 'id');
        params.append('direccion', 'DESC');
        
        const url = `${API_URL}get_users.php?${params.toString()}`;
        
        const response = await fetch(url);
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Error al cargar usuarios');
        }
        
        usuarios = data.data;
        
        // Actualizar estadísticas
        updateStats(data.stats);
        
        // Renderizar tabla
        renderUsersTable();
        
    } catch (error) {
        console.error('Error:', error);
        showError('Error al cargar usuarios: ' + error.message);
    } finally {
        showLoading(false);
    }
}

/**
 * Crear o actualizar usuario
 */
async function handleSubmit(e) {
    e.preventDefault();
    
    // Limpiar errores previos
    hideError();
    
    // Obtener datos del formulario
    const formData = {
        nombre: document.getElementById('nombre').value.trim(),
        email: document.getElementById('email').value.trim(),
        tipo_usuario: document.getElementById('tipo_usuario').value
    };
    
    // Validar en el cliente usando el validador
    const validator = new UserValidator();
    
    if (!validator.validateNombre(formData.nombre)) {
        showError(validator.getErrors().join(', '));
        return;
    }
    
    if (!validator.validateEmail(formData.email)) {
        showError(validator.getErrors().join(', '));
        return;
    }
    
    // Determinar si es creación o actualización
    const userId = document.getElementById('user-id').value;
    const isEdit = userId && userId !== '';
    
    if (isEdit) {
        formData.id = parseInt(userId);
        await updateUser(formData);
    } else {
        await createUser(formData);
    }
}

/**
 * Crear nuevo usuario
 */
async function createUser(userData) {
    const button = document.getElementById('btn-submit');
    button.disabled = true;
    button.innerHTML = '<span>⏳ Creando...</span>';
    
    try {
        const response = await fetch(`${API_URL}create_user.php`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(userData)
        });
        
        const data = await response.json();
        
        if (!data.success) {
            if (data.errors) {
                showError(data.errors.join(', '));
            } else {
                showError(data.error || 'Error al crear usuario');
            }
            return;
        }
        
        // Mostrar notificación de éxito
        showNotification('success', '✅ Usuario creado exitosamente');
        
        // Limpiar formulario
        document.getElementById('user-form').reset();
        
        // Recargar lista
        await loadUsers();
        
    } catch (error) {
        console.error('Error:', error);
        showError('Error al crear usuario: ' + error.message);
    } finally {
        button.disabled = false;
        button.innerHTML = '<span>➕ Crear Usuario</span>';
    }
}

/**
 * Actualizar usuario existente
 */
async function updateUser(userData) {
    const button = document.getElementById('btn-submit');
    button.disabled = true;
    button.innerHTML = '<span>⏳ Actualizando...</span>';
    
    try {
        const response = await fetch(`${API_URL}update_user.php`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(userData)
        });
        
        const data = await response.json();
        
        if (!data.success) {
            if (data.errors) {
                showError(data.errors.join(', '));
            } else {
                showError(data.error || 'Error al actualizar usuario');
            }
            return;
        }
        
        showNotification('success', '✅ Usuario actualizado exitosamente');
        
        // Cancelar edición
        cancelEdit();
        
        // Recargar lista
        await loadUsers();
        
    } catch (error) {
        console.error('Error:', error);
        showError('Error al actualizar usuario: ' + error.message);
    } finally {
        button.disabled = false;
        button.innerHTML = '<span id="btn-text">💾 Guardar Cambios</span>';
    }
}

/**
 * Eliminar usuario
 */
async function deleteUser(id) {
    if (!confirm('¿Estás seguro de que quieres eliminar este usuario?')) {
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}delete_user.php?id=${id}`, {
            method: 'DELETE'
        });
        
        const data = await response.json();
        
        if (!data.success) {
            showError(data.error || 'Error al eliminar usuario');
            return;
        }
        
        showNotification('success', '✅ Usuario eliminado exitosamente');
        
        // Recargar lista
        await loadUsers();
        
    } catch (error) {
        console.error('Error:', error);
        showError('Error al eliminar usuario: ' + error.message);
    }
}

// =====================================================
// FUNCIONES DE UI
// =====================================================

/**
 * Renderizar tabla de usuarios
 */
function renderUsersTable() {
    const tbody = document.getElementById('users-tbody');
    const noResults = document.getElementById('no-results');
    
    if (usuarios.length === 0) {
        tbody.innerHTML = '';
        noResults.classList.remove('hidden');
        return;
    }
    
    noResults.classList.add('hidden');
    
    tbody.innerHTML = usuarios.map(user => {
        const iniciales = getIniciales(user.nombre);
        const tipoBadge = user.tipo_usuario === 'admin' ? 'badge-admin' : 'badge-normal';
        const tipoTexto = user.tipo_usuario === 'admin' ? '🔑 Admin' : '👤 Normal';
        const estadoBadge = user.activo ? 'badge-active' : 'badge-inactive';
        const estadoTexto = user.activo ? 'Activo' : 'Inactivo';
        const fecha = formatDate(user.fecha_creacion);
        
        return `
            <tr>
                <td>${user.id}</td>
                <td>
                    <div class="user-initials">${iniciales}</div>
                </td>
                <td><strong>${escapeHtml(user.nombre)}</strong></td>
                <td>${escapeHtml(user.email)}</td>
                <td><span class="badge ${tipoBadge}">${tipoTexto}</span></td>
                <td><span class="badge ${estadoBadge}">${estadoTexto}</span></td>
                <td>${fecha}</td>
                <td>
                    <div class="table-actions">
                        <button class="btn btn-warning" onclick="editUser(${user.id})">
                            ✏️ Editar
                        </button>
                        <button class="btn btn-danger" onclick="deleteUser(${user.id})">
                            🗑️ Eliminar
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

/**
 * Editar usuario
 */
function editUser(id) {
    const user = usuarios.find(u => u.id === id);
    
    if (!user) {
        showError('Usuario no encontrado');
        return;
    }
    
    // Llenar formulario
    document.getElementById('user-id').value = user.id;
    document.getElementById('nombre').value = user.nombre;
    document.getElementById('email').value = user.email;
    document.getElementById('tipo_usuario').value = user.tipo_usuario;
    
    // Cambiar título y botón
    document.getElementById('form-title').textContent = '✏️ Editar Usuario';
    document.getElementById('btn-text').textContent = '💾 Guardar Cambios';
    
    // Mostrar botón cancelar
    document.querySelector('.form-actions').classList.add('editing');
    
    // Scroll al formulario
    document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth' });
    
    usuarioEnEdicion = user;
}

/**
 * Cancelar edición
 */
function cancelEdit() {
    // Limpiar formulario
    document.getElementById('user-form').reset();
    document.getElementById('user-id').value = '';
    
    // Restaurar títulos
    document.getElementById('form-title').textContent = '➕ Agregar Nuevo Usuario';
    document.getElementById('btn-text').textContent = '➕ Crear Usuario';
    
    // Ocultar botón cancelar
    document.querySelector('.form-actions').classList.remove('editing');
    
    usuarioEnEdicion = null;
    hideError();
}

/**
 * Actualizar estadísticas
 */
function updateStats(stats) {
    document.getElementById('stat-total').textContent = stats.total || 0;
    document.getElementById('stat-admins').textContent = stats.admins || 0;
    document.getElementById('stat-normales').textContent = stats.normales || 0;
    document.getElementById('stat-activos').textContent = stats.activos || 0;
}

/**
 * Limpiar filtros
 */
function clearFilters() {
    document.getElementById('filter-search').value = '';
    document.getElementById('filter-tipo').value = '';
    document.getElementById('filter-activo').value = '1';
    loadUsers();
}

/**
 * Mostrar/ocultar loading
 */
function showLoading(show) {
    const loading = document.getElementById('loading');
    const table = document.getElementById('users-table');
    
    if (show) {
        loading.classList.remove('hidden');
        table.style.opacity = '0.5';
    } else {
        loading.classList.add('hidden');
        table.style.opacity = '1';
    }
}

/**
 * Mostrar error en formulario
 */
function showError(message) {
    const errorDiv = document.getElementById('form-errors');
    errorDiv.textContent = message;
    errorDiv.classList.remove('hidden');
}

/**
 * Ocultar error
 */
function hideError() {
    document.getElementById('form-errors').classList.add('hidden');
}

/**
 * Mostrar notificación temporal
 * Demuestra el patrón Observer - el sistema notifica eventos
 */
function showNotification(type, message) {
    // Crear elemento de notificación
    const notification = document.createElement('div');
    notification.className = `alert alert-${type}`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    notification.style.animation = 'slideIn 0.3s ease';
    notification.textContent = message;
    
    document.body.appendChild(notification);
    
    // Remover después de 3 segundos
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// =====================================================
// FUNCIONES AUXILIARES
// =====================================================

/**
 * Obtener iniciales de un nombre
 */
function getIniciales(nombre) {
    return nombre
        .split(' ')
        .map(palabra => palabra[0])
        .join('')
        .substring(0, 2)
        .toUpperCase();
}

/**
 * Formatear fecha
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

/**
 * Escapar HTML para prevenir XSS
 */
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Agregar animaciones CSS dinámicamente
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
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
document.head.appendChild(style);

console.log('✅ App.js cargado correctamente');
