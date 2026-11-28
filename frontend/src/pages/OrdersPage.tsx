import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { fetchOrders, type OrderSummary } from '../api/orders';
import { useAuth } from '../auth/AuthContext';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import { formatMoneyEur } from '../utils/money';
import './commerce.css';

export function OrdersPage() {
  const { buyer, loading: authLoading } = useAuth();
  const [orders, setOrders] = useState<OrderSummary[]>([]);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!buyer) return;
    fetchOrders()
      .then((data) => setOrders(data.items))
      .catch(() => setError('Could not load orders.'));
  }, [buyer]);

  if (authLoading) return <LoadingState label="Loading…" />;
  if (!buyer) {
    return (
      <section className="commerce-page storefront-content-width">
        <h1>Orders</h1>
        <p>
          <Link to="/login">Sign in</Link> to view your orders.
        </p>
      </section>
    );
  }

  if (error) return <ErrorState message={error} />;
  if (orders.length === 0) return <p className="commerce-empty storefront-content-width">No orders yet.</p>;

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Your orders</h1>
      <ul className="order-list">
        {orders.map((order) => (
          <li key={order.orderId}>
            <Link to={`/orders/${order.orderId}`}>
              <span>{new Date(order.placedAt).toLocaleString()}</span>
              <span>{order.status}</span>
              <span>{formatMoneyEur(order.totalCents)}</span>
            </Link>
          </li>
        ))}
      </ul>
    </section>
  );
}