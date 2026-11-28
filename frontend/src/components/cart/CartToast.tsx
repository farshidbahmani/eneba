import { useEffect } from 'react';
import { useCart } from '../../cart/CartContext';
import './cart-toast.css';

export function CartToast() {
  const { flash, clearFlash } = useCart();

  useEffect(() => {
    if (!flash) return undefined;
    const timer = window.setTimeout(() => clearFlash(), 4000);
    return () => window.clearTimeout(timer);
  }, [flash, clearFlash]);

  if (!flash) return null;

  return (
    <div className={`cart-toast cart-toast--${flash.type}`} role="status">
      {flash.message}
    </div>
  );
}