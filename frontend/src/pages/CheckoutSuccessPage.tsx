import { useEffect, useState } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { useCart } from '../cart/CartContext';
import { awaitCheckoutFulfillment } from '../checkout/awaitCheckoutFulfillment';
import { getUserFacingError } from '../api/problems';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import './commerce.css';

export function CheckoutSuccessPage() {
  const { buyer, loading: authLoading } = useAuth();
  const { refresh: refreshCart } = useCart();
  const [params] = useSearchParams();
  const orderId = params.get('orderId');
  const checkoutSessionId = params.get('session_id');
  const navigate = useNavigate();
  const [phase, setPhase] = useState<'waiting' | 'fulfilled' | 'failed' | 'pending'>('waiting');
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (authLoading || !buyer || !orderId) return;

    let cancelled = false;

    void (async () => {
      try {
        const result = await awaitCheckoutFulfillment(orderId, checkoutSessionId, refreshCart);
        if (!cancelled) setPhase(result);
      } catch (err) {
        if (!cancelled) setError(getUserFacingError(err));
      }
    })();

    return () => {
      cancelled = true;
    };
  }, [authLoading, buyer, checkoutSessionId, orderId, refreshCart]);

  if (authLoading) return <LoadingState label="Loading…" />;
  if (!buyer) {
    return (
      <section className="commerce-page storefront-content-width">
        <p>
          <Link to="/login">Sign in</Link> to view your order status.
        </p>
      </section>
    );
  }

  if (!orderId) return <ErrorState message="Missing order reference from Stripe." />;

  if (error) return <ErrorState message={error} />;

  if (phase === 'waiting') {
    return (
      <section className="commerce-page storefront-content-width">
        <h1>Payment received</h1>
        <LoadingState label="Confirming your order and preparing digital keys…" />
        <p className="checkout-success__note">This usually takes a few seconds after Stripe redirects you here.</p>
      </section>
    );
  }

  if (phase === 'fulfilled') {
    return (
      <section className="commerce-page storefront-content-width">
        <h1>Order complete</h1>
        <p>Your payment was confirmed and digital keys are ready.</p>
        <button type="button" className="commerce-primary" onClick={() => navigate(`/orders/${orderId}`)}>
          View order & keys
        </button>
      </section>
    );
  }

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Payment processing</h1>
      <p>
        {phase === 'failed'
          ? 'Payment could not be completed. Your cart and inventory reservations may have been released.'
          : 'We could not confirm fulfillment yet. Ensure Stripe webhooks are forwarded (stripe listen) or open your order to check status.'}
      </p>
      <Link className="commerce-primary" to={`/orders/${orderId}`}>
        Check order status
      </Link>
      <Link className="commerce-secondary" to="/cart">
        Return to cart
      </Link>
    </section>
  );
}