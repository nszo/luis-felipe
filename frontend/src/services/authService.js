import { apiRequest, API_ENDPOINTS } from '../config/api';

export const authService = {
  // Inicializar usuario administrador por defecto (ya no necesario con API)
  initializeDefaultAdmin: () => {
    console.log('Inicialización automática deshabilitada - usar API');
  },

  // Login
  login: async (username, password) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.auth.login, {
        method: 'POST',
        body: JSON.stringify({ username, password })
      });

      // Guardar token en localStorage
      localStorage.setItem('auth_token', response.data.token);
      localStorage.setItem('auth_user', JSON.stringify(response.data.user));

      return { success: true, user: response.data.user };
    } catch (error) {
      return { success: false, error: error.message };
    }
  },

  // Register
  register: async (userData) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.auth.register, {
        method: 'POST',
        body: JSON.stringify(userData)
      });

      // Auto login después del registro
      return await authService.login(userData.username, userData.password);
    } catch (error) {
      return { success: false, error: error.message };
    }
  },

  // Logout
  logout: () => {
    localStorage.removeItem('auth_token');
    localStorage.removeItem('auth_user');
    return { success: true };
  },

  // Verificar si está autenticado
  isAuthenticated: () => {
    const token = localStorage.getItem('auth_token');
    const user = localStorage.getItem('auth_user');
    return !!(token && user);
  },

  // Obtener usuario actual
  getCurrentUser: () => {
    const userStr = localStorage.getItem('auth_user');
    return userStr ? JSON.parse(userStr) : null;
  },

  // Actualizar perfil de usuario
  updateProfile: async (userData) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.users.updateProfile, {
        method: 'PUT',
        body: JSON.stringify(userData)
      });

      // Actualizar usuario en localStorage
      localStorage.setItem('auth_user', JSON.stringify(response.data.user));

      return { success: true, user: response.data.user };
    } catch (error) {
      return { success: false, error: error.message };
    }
  },

  // Cambiar contraseña
  changePassword: async (currentPassword, newPassword) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.users.changePassword, {
        method: 'POST',
        body: JSON.stringify({
          currentPassword,
          newPassword
        })
      });

      return { success: true };
    } catch (error) {
      return { success: false, error: error.message };
    }
  },

  // Recuperar contraseña
  forgotPassword: async (username) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.auth.forgotPassword, {
        method: 'POST',
        body: JSON.stringify({ username })
      });

      return { success: true, message: response.message };
    } catch (error) {
      return { success: false, error: error.message };
    }
  },

  // Verificar si el usuario actual es administrador
  isAdmin: () => {
    const user = authService.getCurrentUser();
    return user?.role === 'admin';
  },

  // Obtener todos los usuarios (solo para administradores)
  getAllUsers: async () => {
    try {
      const response = await apiRequest(API_ENDPOINTS.admin.users);
      return { success: true, users: response.data };
    } catch (error) {
      return { success: false, error: error.message };
    }
  }
};

// Exportar la función apiRequest para uso en otros servicios
export { apiRequest };