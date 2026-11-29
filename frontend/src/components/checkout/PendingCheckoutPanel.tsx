import { useState } from 'react';
import { Link } from 'react-router-dom';
import { createCheckoutSession } from '../../api/cart';
import { cancelBuyerOrder, type PendingCheckoutOrder } from '../../api/orders';
import { getUserFacingError } from '../../api/problems';
import { redirectToStripeHostedCheckout } from '../../checkout/stripeHostedCheckout';
import { formatMoneyEur } from '../../utils/money';

interface PendingCheckoutPanelProps {
  pending: PendingCheckoutOrder;
  onCancelled: () => void;
  onResumed: () => void;
}

export function PendingCheckoutPanel({ pending, onCancelled, onResumed }: PendingCheckoutPanelProps) {
  const [busy, setBusy] = useState<'continue' | 'cancel' | null>(null);
  const [feedback, setFeedback] = useState<{ type: 'error' | 'success'; message: string } | null>(null);

  const continuePayment = async () => {
    setBusy('continue');
    setFeedback(null);
    try {
      const session = await createCheckoutSession(pending.orderId);
      onResumed();
      redirectToStripeHostedCheckout(session.checkoutUrl);
    } catch (error) {
      setBusy(null);
      setFeedback({ type: 'error', message: getUserFacingError(error) });
    }
  };

  const cancelOrder = async () => {
    const confirmed = window.confirm(
      'Cancel this pending order? Reserved keys will be released and you can start a new checkout.',
    );
    if (!confirmed) return;

    setBusy('cancel');
    setFeedback(null);
    try {
      await cancelBuyerOrder(pending.orderId);
      setFeedback({ type: 'success', message: 'Order cancelled. You can start a new checkout below.' });
      onCancelled();
    } catch (error) {
      setFeedback({ type: 'error', message: getUserFacingError(error) });
    } finally {
      setBusy(null);
    }
  };

  return (
    <section className="checkout-pending" aria-labelledby="checkout-pending-title">
      <h2 id="checkout-pending-title">Pending payment</h2>
      <p className="checkout-pending__lead">
        You already have an order waiting for payment. Complete it or cancel it before starting a new checkout.
      </p>

      <dl className="checkout-pending__summary">
        <div>
          <dt>Order</dt>
          <dd>
            <code>{pending.orderId}</code>
          </dd>
        </div>
        <div>
          <dt>Total due</dt>
          <dd>{formatMoneyEur(pending.totalCents)}</dd>
        </div>
        <div>
          <dt>Lines</dt>
          <dd>{pending.lineCount}</dd>
        </div>
        {pending.reservationExpiresAt ? (
          <div>
            <dt>Reservation holds until</dt>
            <dd>{new Date(pending.reservationExpiresAt).toLocaleString()}</dd>
          </div>
        ) : null}
      </dl>

      {feedback ? (
        <LabelledFeedback feedback={feedback} />
      ) : null}

      <div className="checkout-actions">
        {pending.actions.canContinuePayment ? (
          <button
            type="button"
            className="commerce-primary"
            disabled={busy !== null}
            onClick={() => void continuePayment()}
          >
            {busy === 'continue' ? 'Redirecting to Stripe…' : 'Continue payment'}
          </button>
        ) : null}
        <Link className="commerce-secondary" to={`/orders/${pending.orderId}`}>
          View order details
        </Link>
        {pending.actions.canCancel ? (
          <button
            type="button"
            className="commerce-secondary"
            disabled={busy !== null}
            onClick={() => void cancelOrder()}
          >
            {busy === 'cancel' ? 'Cancelling…' : 'Cancel order'}
          </button>
        ) : null}
      </div>
    </section>
  );
}

function LabelledFeedback({ feedback }: { feedback: { type: 'error' | 'success'; message: string } }) {
  const className =
    feedback.type === 'error' ? 'cart-page__banner cart-page__banner--error' : 'cart-page__banner cart-page__banner--success';

  return (
    <div className={className} role={feedback.type === 'error' ? 'alert' : 'status'}>
      {feedback.message}
    </div>
  );
}