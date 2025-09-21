import React, { createContext, useContext, useState, useEffect } from 'react';
import { transactionService } from '../services/transactionService';
import { authService } from '../services/authService';
import { useAuth } from './AuthContext';

const MoneyContext = createContext();

export const useMoney = () => {
  const context = useContext(MoneyContext);
  if (!context) {
    throw new Error('useMoney debe ser usado dentro de MoneyProvider');
  }
  return context;
};

export const MoneyProvider = ({ children }) => {
  const [totalAmount, setTotalAmount] = useState(0);
  const [isAmountSet, setIsAmountSet] = useState(false);
  const [loading, setLoading] = useState(true);
  const { isAuthenticated, user } = useAuth();

  // Cargar estadísticas del usuario desde la API
  useEffect(() => {
    const loadUserStats = async () => {
      // Solo cargar estadísticas si el usuario está autenticado
      if (!isAuthenticated || !user) {
        setLoading(false);
        return;
      }

      try {
        setLoading(true);
        const stats = await transactionService.getUserStats();
        
        if (stats && stats.totalSavings !== undefined) {
          setTotalAmount(stats.totalSavings);
          setIsAmountSet(true);
        }
      } catch (error) {
        console.error('Error loading user stats:', error);
        // Fallback a localStorage si la API falla
        const savedAmount = localStorage.getItem('userTotalAmount');
        const savedIsSet = localStorage.getItem('userAmountSet');
        
        if (savedAmount) {
          setTotalAmount(parseFloat(savedAmount));
        }
        if (savedIsSet === 'true') {
          setIsAmountSet(true);
        }
      } finally {
        setLoading(false);
      }
    };

    loadUserStats();
  }, [isAuthenticated, user]);

  const setUserAmount = (amount) => {
    setTotalAmount(amount);
    // También guardar en localStorage como backup
    localStorage.setItem('userTotalAmount', amount.toString());
    localStorage.setItem('userAmountSet', 'true');
    setIsAmountSet(true);
  };

  const resetAmount = () => {
    setTotalAmount(0);
    setIsAmountSet(false);
    localStorage.removeItem('userTotalAmount');
    localStorage.removeItem('userAmountSet');
  };

  const refreshStats = async () => {
    // Solo refrescar si el usuario está autenticado
    if (!isAuthenticated || !user) {
      return;
    }

    try {
      const stats = await transactionService.getUserStats();
      if (stats && stats.totalSavings !== undefined) {
        setTotalAmount(stats.totalSavings);
        setIsAmountSet(true);
      }
    } catch (error) {
      console.error('Error refreshing stats:', error);
    }
  };

  const value = {
    totalAmount,
    isAmountSet,
    loading,
    setUserAmount,
    resetAmount,
    refreshStats
  };

  return (
    <MoneyContext.Provider value={value}>
      {children}
    </MoneyContext.Provider>
  );
};
