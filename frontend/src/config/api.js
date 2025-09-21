/**
 * Configuración de la API
 */

// URL base de la API según el entorno
const API_BASE_URL = import.meta.env.VITE_API_URL || 'http://localhost:8000/api';

// Configuración de la API
export const apiConfig = {
  baseURL: API_BASE_URL,
  timeout: 10000, // 10 segundos
  headers: {
    'Content-Type': 'application/json',
  }
};

// Función helper para hacer peticiones HTTP
export const apiRequest = async (endpoint, options = {}) => {
  const url = `${apiConfig.baseURL}${endpoint}`;
  const token = localStorage.getItem('auth_token');
  
  const config = {
    ...apiConfig,
    ...options,
    headers: {
      ...apiConfig.headers,
      ...options.headers,
    }
  };

  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }

  try {
    const response = await fetch(url, config);
    const data = await response.json();

    if (!response.ok) {
      throw new Error(data.message || 'Error en la petición');
    }

    return data;
  } catch (error) {
    console.error('API Error:', error);
    throw error;
  }
};

// Endpoints de la API
export const API_ENDPOINTS = {
  // Autenticación
  auth: {
    login: '/auth/login',
    register: '/auth/register',
    me: '/auth/me',
    logout: '/auth/logout',
    forgotPassword: '/auth/forgot-password',
    resetPassword: '/auth/reset-password'
  },
  
  // Usuarios
  users: {
    profile: '/users/profile',
    updateProfile: '/users/profile/update',
    changePassword: '/users/change-password'
  },
  
  // Transacciones
  transactions: {
    list: '/transactions',
    create: '/transactions/create',
    stats: '/transactions/stats',
    categories: '/transactions/categories',
    delete: (id) => `/transactions/${id}/delete`
  },
  
  // Metas
  goals: {
    list: '/goals',
    create: '/goals/create',
    update: (id) => `/goals/${id}/update`,
    delete: (id) => `/goals/${id}/delete`
  },
  
  // Logros
  achievements: {
    list: '/achievements',
    show: (id) => `/achievements/${id}`
  },
  
  // Notificaciones
  notifications: {
    list: '/notifications',
    markRead: '/notifications/mark-read',
    markAllRead: '/notifications/mark-all-read',
    delete: (id) => `/notifications/${id}/delete`
  },
  
  // Soporte
  support: {
    tickets: '/support/tickets',
    createTicket: '/support/tickets/create',
    showTicket: (id) => `/support/tickets/${id}`
  },
  
  // Administración
  admin: {
    users: '/admin/users',
    createUser: '/admin/users/create',
    updateUser: (id) => `/admin/users/${id}/update`,
    deleteUser: (id) => `/admin/users/${id}/delete`,
    tickets: '/admin/tickets',
    respondTicket: (id) => `/admin/tickets/${id}/respond`,
    stats: '/admin/stats',
    logs: '/admin/logs'
  },
  
  // Sistema
  system: {
    health: '/system/health',
    welcome: '/system/welcome'
  }
};

export default apiConfig;
