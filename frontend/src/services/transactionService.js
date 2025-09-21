import { apiRequest, API_ENDPOINTS } from '../config/api';

export const transactionService = {
  // Crear nueva transacción
  create: async (transactionData) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.transactions.create, {
        method: 'POST',
        body: JSON.stringify(transactionData)
      });

      return { success: true, transaction: response.data.transaction };
    } catch (error) {
      console.error('Error creating transaction:', error);
      return { success: false, error: error.message };
    }
  },

  // Obtener transacciones del usuario
  getByUser: async (userId, options = {}) => {
    try {
      const params = new URLSearchParams();
      if (options.type) params.append('type', options.type);
      if (options.limit) params.append('limit', options.limit);
      if (options.offset) params.append('offset', options.offset);

      const queryString = params.toString();
      const endpoint = `${API_ENDPOINTS.transactions.list}${queryString ? `?${queryString}` : ''}`;
      
      const response = await apiRequest(endpoint);
      return response.data;
    } catch (error) {
      console.error('Error getting transactions:', error);
      return [];
    }
  },

  // Obtener transacciones por tipo
  getByType: async (userId, type) => {
    try {
      const response = await apiRequest(`${API_ENDPOINTS.transactions.list}?type=${type}`);
      return response.data;
    } catch (error) {
      console.error('Error getting transactions by type:', error);
      return [];
    }
  },

  // Obtener estadísticas del usuario
  getUserStats: async (userId) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.transactions.stats);
      return response.data;
    } catch (error) {
      console.error('Error getting user stats:', error);
      return {
        totalIncome: 0,
        totalExpenses: 0,
        totalSavings: 0,
        transactionCount: 0
      };
    }
  },

  // Eliminar transacción
  delete: async (transactionId) => {
    try {
      await apiRequest(API_ENDPOINTS.transactions.delete(transactionId), {
        method: 'DELETE'
      });

      return { success: true };
    } catch (error) {
      console.error('Error deleting transaction:', error);
      return { success: false, error: error.message };
    }
  },

  // Obtener categorías disponibles
  getCategories: async (type) => {
    try {
      const response = await apiRequest(API_ENDPOINTS.transactions.categories);
      return type === 'income' ? response.data.income : response.data.expense;
    } catch (error) {
      console.error('Error getting categories:', error);
      // Fallback a categorías por defecto
      const incomeCategories = [
        'Salario',
        'Freelance',
        'Inversiones',
        'Ventas',
        'Bonificaciones',
        'Otros ingresos'
      ];
      
      const expenseCategories = [
        'Alimentación',
        'Transporte',
        'Vivienda',
        'Entretenimiento',
        'Salud',
        'Educación',
        'Ropa',
        'Servicios',
        'Otros gastos'
      ];
      
      return type === 'income' ? incomeCategories : expenseCategories;
    }
  }
};

