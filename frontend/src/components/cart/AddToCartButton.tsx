import { useEffect, useState } from 'react';
import { useCart } from '../../cart/CartContext';
import './cart-actions.css';

interface AddToCartButtonProps {
  offerId: string;
  disabled?: boolean;
  label?: string;
}

export function AddToCartButton({ offerId, disabled, label = 'Add to cart' }: AddToCartButtonProps) {
  const { addLine } = useCart();
  const [pending, setPending] = useState(false);
  const [done, setDone] = useState(false);

  useEffect(() => {
    if (!done) return undefined;
    const timer = window.setTimeout(() => setDone(false), 2500);
    return () => window.clearTimeout(timer);
  }, [done]);

  return (
    <button
      type="button"
      className={`cart-action-btn${done ? ' cart-action-btn--done' : ''}`}
      disabled={disabled || pending}
      onClick={() => {
        setPending(true);
        void addLine(offerId, 1).then((ok) => {
          if (ok) setDone(true);
          setPending(false);
        });
      }}
    >
      {pending ? 'Adding…' : done ? 'Added ✓' : label}
    </button>
  );
}