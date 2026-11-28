import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  commitCheckoutReview,
  createCheckoutReview,
  createCheckoutSession,
  type CheckoutReviewResponse,
} from '../api/cart';
import { useAuth } from '../auth/AuthContext';
import { ApiError, getUserFacingError } from '../api/problems';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import { redirectToStripeHostedCheckout } from '../checkout/stripeHostedCheckout';
import { formatMoneyEur } from '../utils/money';
import './commerce.css';

export function CheckoutPage() {
  const { buyer, loading: authLoading } = useAuth();
  const [review, setReview] = useState<CheckoutReviewResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [redirecting, setRedirecting] = useState(false);

  useEffect(() => {
    if (authLoading || !buyer) return;
    createCheckoutReview()
      .then((payload) => {
        setReview(payload);
        setError(null);
      })
      .catch((err) => setError(getUserFacingError(err)));
  }, [authLoading, buyer]);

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

  if (error && !review) return <ErrorState message={error} />;
  if (!review) return <LoadingState label="Preparing checkout review…" />;

  const payWithStripe = async () => {
    setError(null);
    setRedirecting(true);
    try {
      const commit = await commitCheckoutReview(review.reviewId);
      const session = await createCheckoutSession(commit.orderId);
      redirectToStripeHostedCheckout(session.checkoutUrl);
    } catch (err) {
      setRedirecting(false);
      setError(
        err instanceof ApiError
          ? getUserFacingError(err)
          : err instanceof Error
            ? err.message
            : getUserFacingError(err),
      );
    }
  };

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Checkout</h1>
      <p className="checkout-intro">Prices and stock were verified on the server. You will complete payment on Stripe&apos;s secure checkout page.</p>

      {error ? (
        <div className="cart-page__banner cart-page__banner--error" role="alert">
          {error}
        </div>
      ) : null}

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
    </section>
  );
}