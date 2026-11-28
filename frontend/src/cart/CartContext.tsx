import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from 'react';
import {
  addCartLine,
  cartItemCount,
  fetchCart,
  removeCartLine,
  updateCartLine,
  type CartResponse,
} from '../api/cart';
import { getUserFacingError } from '../api/problems';
import { useAuth } from '../auth/AuthContext';

interface CartFlash {
  type: 'success' | 'error';
  message: string;
}

interface CartContextValue {
  cart: CartResponse | null;
  itemCount: number;
  loading: boolean;
  updatingOfferId: string | null;
  flash: CartFlash | null;
  clearFlash: () => void;
  refresh: () => Promise<void>;
  addLine: (offerId: string, quantity?: number) => Promise<boolean>;
  setQuantity: (offerId: string, quantity: number) => Promise<void>;
  removeLine: (offerId: string) => Promise<void>;
  notifyCartMessage: (type: CartFlash['type'], message: string) => void;
}

const CartContext = createContext<CartContextValue | null>(null);

export function CartProvider({ children }: { children: ReactNode }) {
  const { buyer } = useAuth();
  const [cart, setCart] = useState<CartResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [updatingOfferId, setUpdatingOfferId] = useState<string | null>(null);
  const [flash, setFlash] = useState<CartFlash | null>(null);

  const clearFlash = useCallback(() => setFlash(null), []);

  const refresh = useCallback(async () => {
    try {
      const next = await fetchCart();
      setCart(next);
    } catch {
      setCart({ lines: [], subtotalCents: 0 });
    }
  }, []);

  useEffect(() => {
    setLoading(true);
    void refresh().finally(() => setLoading(false));
  }, [refresh, buyer?.buyerId]);

  const addLine = useCallback(async (offerId: string, quantity = 1) => {
    try {
      const next = await addCartLine(offerId, quantity);
      setCart(next);
      setFlash({ type: 'success', message: 'Added to cart' });
      return true;
    } catch (error) {
      setFlash({ type: 'error', message: getUserFacingError(error) });
      return false;
    }
  }, []);

  const setQuantity = useCallback(async (offerId: string, quantity: number) => {
    setUpdatingOfferId(offerId);
    try {
      const next = await updateCartLine(offerId, quantity);
      setCart(next);
    } catch (error) {
      setFlash({ type: 'error', message: getUserFacingError(error) });
      await refresh();
    } finally {
      setUpdatingOfferId(null);
    }
  }, [refresh]);

  const notifyCartMessage = useCallback((type: CartFlash['type'], message: string) => {
    setFlash({ type, message });
  }, []);

  const removeLineHandler = useCallback(async (offerId: string) => {
    setUpdatingOfferId(offerId);
    try {
      const next = await removeCartLine(offerId);
      setCart(next);
    } catch (error) {
      setFlash({ type: 'error', message: getUserFacingError(error) });
    } finally {
      setUpdatingOfferId(null);
    }
  }, []);

  const value = useMemo(
    () => ({
      cart,
      itemCount: cartItemCount(cart),
      loading,
      updatingOfferId,
      flash,
      clearFlash,
      refresh,
      addLine,
      setQuantity,
      removeLine: removeLineHandler,
      notifyCartMessage,
    }),
    [cart, loading, updatingOfferId, flash, clearFlash, refresh, addLine, setQuantity, removeLineHandler, notifyCartMessage],
  );

  return <CartContext.Provider value={value}>{children}</CartContext.Provider>;
}

export function useCart(): CartContextValue {
  const ctx = useContext(CartContext);
  if (!ctx) throw new Error('useCart must be used within CartProvider');
  return ctx;
}