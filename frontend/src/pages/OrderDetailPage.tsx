import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { fetchOrderDetail, type OrderDetailResponse } from '../api/orders';
import { useAuth } from '../auth/AuthContext';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import { formatMoneyEur } from '../utils/money';
import './commerce.css';

export function OrderDetailPage() {
  const { orderId } = useParams<{ orderId: string }>();
  const { buyer, loading: authLoading } = useAuth();
  const [data, setData] = useState<OrderDetailResponse | null>(null);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    if (!orderId || !buyer) return;
    fetchOrderDetail(orderId)
      .then(setData)
      .catch(() => setError('Order not found.'));
  }, [orderId, buyer]);

  if (authLoading) return <LoadingState label="Loading…" />;
  if (!buyer) {
    return (
      <section className="commerce-page storefront-content-width">
        <p>
          <Link to="/login">Sign in</Link> to view this order.
        </p>
      </section>
    );
  }

  if (error || !data) return <ErrorState message={error ?? 'Order unavailable.'} />;

  return (
    <section className="commerce-page storefront-content-width">
      <h1>Order {data.order.orderId}</h1>
      <p>
        {data.order.status} · {formatMoneyEur(data.order.totalCents)} ·{' '}
        {new Date(data.order.placedAt).toLocaleString()}
      </p>
      <ul className="order-detail-lines">
        {data.lines.map((line) => (
          <li key={line.orderLineId}>
            <img src={line.thumbnailUrl} alt="" width={56} height={70} />
            <div>
              <strong>{line.productTitle}</strong>
              <p>
                {line.quantity} × {formatMoneyEur(line.unitPriceCents)}
              </p>
              {line.keys?.length ? (
                <ul className="order-keys">
                  {line.keys.map((key) => (
                    <li key={key}>
                      <code>{key}</code>
                    </li>
                  ))}
                </ul>
              ) : null}
            </div>
          </li>
        ))}
      </ul>
      <Link to="/orders">← Back to orders</Link>
    </section>
  );
}