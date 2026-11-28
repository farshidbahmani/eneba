import { fetchOrderDetail } from '../api/orders';

export async function pollOrderFulfillment(orderId: string, maxAttempts = 45): Promise<'fulfilled' | 'failed' | 'pending'> {
  for (let attempt = 0; attempt < maxAttempts; ++attempt) {
    const detail = await fetchOrderDetail(orderId);
    if (detail.order.fulfillmentStatus === 'fulfilled' || detail.order.status === 'fulfilled') {
      return 'fulfilled';
    }
    if (
      detail.order.paymentStatus === 'failed'
      || detail.order.status === 'cancelled'
      || detail.order.status === 'payment_failed'
      || detail.order.status === 'fulfillment_failed'
      || detail.order.fulfillmentStatus === 'failed'
    ) {
      return 'failed';
    }
    await new Promise((resolve) => setTimeout(resolve, 1000));
  }

  return 'pending';
}