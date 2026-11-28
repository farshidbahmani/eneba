import { useState } from 'react';
import { fetchProductDetail } from '../../api/client';
import { useCart } from '../../cart/CartContext';
import './cart-actions.css';

interface QuickAddToCartProps {
  productId: string;
  /** When false, no purchasable offer is listed for this product card. */
  purchasable?: boolean;
}

export function QuickAddToCart({ productId, purchasable = true }: QuickAddToCartProps) {
  const { addLine, notifyCartMessage } = useCart();
  const [pending, setPending] = useState(false);

  if (!purchasable) {
    return (
      <button type="button" className="cart-action-btn product-card__add" disabled>
        Out of stock
      </button>
    );
  }

  return (
    <button
      type="button"
      className="cart-action-btn product-card__add"
      disabled={pending}
      onClick={(e) => {
        e.preventDefault();
        setPending(true);
        void fetchProductDetail(productId)
          .then((detail) => {
            const offer = detail.offers
              .filter((row) => row.availability === 'in_stock')
              .sort((a, b) => a.priceCents - b.priceCents)[0];
            if (!offer) {
              notifyCartMessage('error', 'No in-stock offers for this product.');
              return false;
            }
            return addLine(offer.offerId, 1);
          })
          .catch(() => {
            notifyCartMessage('error', 'Could not add this product to your cart.');
            return false;
          })
          .finally(() => setPending(false));
      }}
    >
      {pending ? 'Adding…' : 'Add to cart'}
    </button>
  );
}