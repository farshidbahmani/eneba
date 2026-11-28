import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import {
  fetchBuyerSession,
  loginBuyer,
  logoutBuyer,
  registerBuyer,
  type BuyerSession,
} from '../api/auth';
import { ensureCsrfToken, setCsrfToken } from './session';

interface AuthContextValue {
  buyer: BuyerSession | null;
  loading: boolean;
  register: (email: string, password: string) => Promise<void>;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  refreshSession: () => Promise<void>;
}

const AuthContext = createContext<AuthContextValue | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [buyer, setBuyer] = useState<BuyerSession | null>(null);
  const [loading, setLoading] = useState(true);

  const refreshSession = useCallback(async () => {
    try {
      const session = await fetchBuyerSession();
      setBuyer(session);
    } catch {
      setBuyer(null);
    }
  }, []);

  useEffect(() => {
    let active = true;
    ensureCsrfToken()
      .catch(() => setCsrfToken(''))
      .then(() => fetchBuyerSession())
      .then((session) => {
        if (active) setBuyer(session);
      })
      .catch(() => {
        if (active) setBuyer(null);
      })
      .finally(() => {
        if (active) setLoading(false);
      });
    return () => {
      active = false;
    };
  }, []);

  const register = useCallback(async (email: string, password: string) => {
    const session = await registerBuyer(email, password);
    setBuyer(session);
  }, []);

  const login = useCallback(async (email: string, password: string) => {
    const session = await loginBuyer(email, password);
    setBuyer(session);
  }, []);

  const logout = useCallback(async () => {
    await logoutBuyer();
    setBuyer(null);
  }, []);

  const value = useMemo(
    () => ({ buyer, loading, register, login, logout, refreshSession }),
    [buyer, loading, register, login, logout, refreshSession],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used within AuthProvider');
  return ctx;
}

export type { BuyerSession };