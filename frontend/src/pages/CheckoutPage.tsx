import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  commitCheckoutReview,
  createCheckoutReview,
  createCheckoutSession,
  type CheckoutReviewResponse,
} from '../api/cart';
import { fetchPendingCheckoutOrder, type PendingCheckoutOrder } from '../api/orders';
import { useAuth } from '../auth/AuthContext';
import { ApiError, getUserFacingError } from '../api/problems';
import { useCart } from '../cart/CartContext';
import { PendingCheckoutPanel } from '../components/checkout/PendingCheckoutPanel';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import { redirectToStripeHostedCheckout } from '../checkout/stripeHostedCheckout';
import { formatMoneyEur } from '../utils/money';
import './commerce.css';

export function CheckoutPage() {
  const { buyer, loading: authLoading } = useAuth();
  const { refresh: refreshCart } = useCart();
  const [review, setReview] = useState<CheckoutReviewResponse | null>(null);
  const [pending, setPending] = useState<PendingCheckoutOrder | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [redirecting, setRedirecting] = useState(false);

  const loadPending = async () => {
    const next = await fetchPendingCheckoutOrder();
    setPending(next);
    return next;
  };

  const startNewReview = () => {
    return createCheckoutReview()
      .then((payload) => {
        setReview(payload);
        setError(null);
      })
      .catch((err) => setError(getUserFacingError(err)));
  };

  useEffect(() => {
    if (authLoading || !buyer) return;
    void loadPending().then((blocker) => {
      if (!blocker) void startNewReview();
    });
  }, [authLoading, buyer]);

  const handlePendingCancelled = async () => {
    setPending(null);
    await refreshCart();
    await startNewReview();
  };

  if (authLoading) return <LoadingState label="Loading…" />;
  if (!buyer) {
    return (
      <section className="commerce-page storefront-content-width">
        <h1>Checkout</h1>
        <p>
          <Link to={`/login?redirect=${encodeURIComponent('/checkout')}`}>Sign in</Link> to complete your purchase.
        </p>
      </section>
    );
  }

  if (error && !review && !pending) return <ErrorState message={error} />;
  if (!review && !pending) return <LoadingState label="Preparing checkout review…" />;

  const payWithStripe = async () => {
    if (!review) return;
    setError(null);
    setRedirecting(true);
    try {
      const commit = await commitCheckoutReview(review.reviewId);
      const session = await createCheckoutSession(commit.orderId);
      redirectToStripeHostedCheckout(session.checkoutUrl);
    } catch (err) {
      setRedirecting(false);
      if (err instanceof ApiError) {
        const pendingId = typeof err.extensions.pendingOrderId === 'string' ? err.extensions.pendingOrderId : null;
        if (pendingId) {
          await loadPending();
        }
        setError(getUserFacingError(err));
        return;
      }
      setError(err instanceof Error ? err.message : getUserFacingError(err));
    }
  };

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Checkout</h1>

      {pending ? (
        <PendingCheckoutPanel
          pending={pending}
          onCancelled={() => void handlePendingCancelled()}
          onResumed={() => void refreshCart()}
        />
      ) : (
        <p className="checkout-intro">Prices and stock were verified on the server. You will complete payment on Stripe&apos;s secure checkout page.</p>
      )}

      {error ? (
        <div className="cart-page__banner cart-page__banner--error" role="alert">
          {error}
        </div>
      ) : null}

      {!review || pending ? null : (
        <>

      <ul className="checkout-lines">
        {review.lines.map((line) => (
          <li key={line.offerId}>
            <span>{line.productTitle}</span>
            <span>
              {line.quantity} × {formatMoneyEur(line.unitPriceCents)}
            </span>
            <span>{formatMoneyEur(line.lineTotalCents)}</span>
          </li>
        ))}
      </ul>

      <dl className="checkout-totals">
        <div>
          <dt>Subtotal</dt>
          <dd>{formatMoneyEur(review.subtotalCents)}</dd>
        </div>
        <div>
          <dt>Fees</dt>
          <dd className="checkout-totals__muted">Included at payment</dd>
        </div>
        <div className="checkout-totals__grand">
          <dt>Total due</dt>
          <dd>{formatMoneyEur(review.totalCents)}</dd>
        </div>
      </dl>

      <div className="checkout-actions">
        <Link className="commerce-secondary" to="/cart">
          Back to cart
        </Link>
        <button type="button" className="commerce-primary" disabled={redirecting} onClick={() => void payWithStripe()}>
          {redirecting ? 'Redirecting to Stripe…' : 'Pay with Stripe'}
        </button>
      </div>

          <p className="checkout-pay__hint">
            Use test card <code>4242 4242 4242 4242</code> in Stripe Test Mode. Forward webhooks with{' '}
            <code>stripe listen --forward-to http://127.0.0.1:8000/api/webhooks/stripe</code>.
          </p>
        </>
      )}
    </section>
  );
}