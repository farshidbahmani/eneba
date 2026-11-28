import { Link, useSearchParams } from 'react-router-dom';
import './commerce.css';

export function CheckoutCancelPage() {
  const [params] = useSearchParams();
  const orderId = params.get('orderId');

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Checkout cancelled</h1>
      <p>You left Stripe Checkout without completing payment. Reserved keys may be held until the reservation expires.</p>
      {orderId ? (
        <p>
          Pending order: <code>{orderId}</code>
        </p>
      ) : null}
      <div className="checkout-actions">
        <Link className="commerce-primary" to="/cart">
          Return to cart
        </Link>
        <Link className="commerce-secondary" to="/products">
          Continue shopping
        </Link>
      </div>
    </section>
  );
}