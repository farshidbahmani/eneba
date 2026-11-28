import { Link } from 'react-router-dom';
import { cartCanCheckout, cartEffectiveSubtotal, cartHasUnavailableItems } from '../api/cart';
import { useCart } from '../cart/CartContext';
import { useAuth } from '../auth/AuthContext';
import { CartLineRow } from '../components/cart/CartLineRow';
import { EmptyState } from '../components/ui/EmptyState';
import { LoadingState } from '../components/ui/LoadingState';
import { formatMoneyEur } from '../utils/money';
import './commerce.css';

export function CartPage() {
  const { cart, loading, setQuantity, removeLine, updatingOfferId, flash, clearFlash, refresh } = useCart();
  const { buyer } = useAuth();

  if (loading) {
    return (
      <div className="cart-page">
        <LoadingState label="Loading your cart…" />
      </div>
    );
  }

  const lines = cart?.lines ?? [];
  const subtotal = cart ? cartEffectiveSubtotal(cart) : 0;
  const hasUnavailable = cart ? cartHasUnavailableItems(cart) : false;
  const canCheckout = cart ? cartCanCheckout(cart) : false;

  return (
    <section className="cart-page commerce-page storefront-content-width">
      <header className="cart-page__header">
        <h1>Your cart</h1>
        {lines.length > 0 ? (
          <button type="button" className="cart-page__refresh" onClick={() => void refresh()}>
            Refresh prices
          </button>
        ) : null}
      </header>

      {flash ? (
        <div className={`cart-page__banner cart-page__banner--${flash.type}`} role="alert">
          {flash.message}
          <button type="button" className="cart-page__banner-close" onClick={clearFlash} aria-label="Dismiss">
            ×
          </button>
        </div>
      ) : null}

      {lines.length === 0 ? (
        <EmptyState
          title="Your cart is empty"
          description="Discover deals on PC and console games — your picks will appear here."
          action={
            <Link className="commerce-primary" to="/products">
              Browse catalog
            </Link>
          }
        />
      ) : (
        <div className="cart-page__layout">
          <ul className="cart-lines" aria-label="Cart items">
            {lines.map((line) => (
              <CartLineRow
                key={line.offerId}
                line={line}
                busy={updatingOfferId === line.offerId}
                onQuantityChange={(q) => void setQuantity(line.offerId, q)}
                onRemove={() => void removeLine(line.offerId)}
              />
            ))}
          </ul>
          <aside className="cart-summary" aria-label="Order summary">
            <h2 className="cart-summary__title">Summary</h2>
            <dl className="cart-summary__rows">
              <div>
                <dt>Subtotal</dt>
                <dd>{formatMoneyEur(subtotal)}</dd>
              </div>
              <div>
                <dt>Discounts</dt>
                <dd className="cart-summary__muted">—</dd>
              </div>
              <div className="cart-summary__total-row">
                <dt>Estimated total</dt>
                <dd>{formatMoneyEur(subtotal)}</dd>
              </div>
            </dl>
            <p className="cart-summary__note">Taxes and fees are confirmed at checkout on Stripe.</p>
            {hasUnavailable ? (
              <p className="cart-summary__warn" role="alert">
                Remove or adjust unavailable items before checkout.
              </p>
            ) : null}
            <div className="cart-summary__actions">
              <Link className="commerce-secondary cart-summary__continue" to="/products">
                Continue shopping
              </Link>
              {buyer ? (
                canCheckout ? (
                  <Link className="commerce-primary cart-summary__checkout" to="/checkout">
                    Proceed to checkout
                  </Link>
                ) : (
                  <button type="button" className="commerce-primary cart-summary__checkout" disabled>
                    Proceed to checkout
                  </button>
                )
              ) : (
                <Link
                  className="commerce-primary cart-summary__checkout"
                  to={`/login?redirect=${encodeURIComponent('/checkout')}`}
                >
                  Sign in to checkout
                </Link>
              )}
            </div>
          </aside>
        </div>
      )}
    </section>
  );
}