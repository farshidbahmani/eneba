import { confirmCheckoutSession } from '../api/cart';
import { ApiError } from '../api/problems';
import { pollOrderFulfillment } from './pollOrderFulfillment';

export type CartRefreshHook = () => void | Promise<void>;

export async function awaitCheckoutFulfillment(
  orderId: string,
  checkoutSessionId: string | null,
  onFulfilled?: CartRefreshHook,
): Promise<'fulfilled' | 'failed' | 'pending'> {
  if (checkoutSessionId) {
    try {
      await confirmCheckoutSession(orderId, checkoutSessionId);
    } catch (error) {
      if (error instanceof ApiError && error.status === 409) {
        // Unpaid or webhook beat us to fulfillment — fall through to polling.
      } else if (error instanceof ApiError && error.status >= 500) {
        throw error;
      }
    }
  }

  const result = await pollOrderFulfillment(orderId);
  if (result === 'fulfilled' && onFulfilled) {
    await onFulfilled();
  }

  return result;
}