import { afterEach, describe, expect, it, vi } from 'vitest';

import * as cartApi from '../api/cart';
import { ApiError } from '../api/problems';
import * as pollModule from './pollOrderFulfillment';
import { awaitCheckoutFulfillment } from './awaitCheckoutFulfillment';

describe('awaitCheckoutFulfillment', () => {
  afterEach(() => {
    vi.restoreAllMocks();
  });

  it('confirms with Stripe session id then polls until fulfilled', async () => {
    const confirm = vi.spyOn(cartApi, 'confirmCheckoutSession').mockResolvedValue({
      orderId: 'ord_1',
      status: 'fulfilled',
      paymentStatus: 'succeeded',
      fulfillmentStatus: 'fulfilled',
    });
    const poll = vi.spyOn(pollModule, 'pollOrderFulfillment').mockResolvedValue('fulfilled');

    await expect(awaitCheckoutFulfillment('ord_1', 'cs_test_abc')).resolves.toBe('fulfilled');

    expect(confirm).toHaveBeenCalledWith('ord_1', 'cs_test_abc');
    expect(poll).toHaveBeenCalledWith('ord_1');
  });

  it('polls when confirm returns payment not verified', async () => {
    vi.spyOn(cartApi, 'confirmCheckoutSession').mockRejectedValue(
      new ApiError('Stripe has not reported this checkout as paid yet.', 409),
    );
    const poll = vi.spyOn(pollModule, 'pollOrderFulfillment').mockResolvedValue('pending');

    await expect(awaitCheckoutFulfillment('ord_1', 'cs_test_abc')).resolves.toBe('pending');
    expect(poll).toHaveBeenCalledWith('ord_1');
  });

  it('invokes cart refresh hook when polling reaches fulfilled', async () => {
    vi.spyOn(cartApi, 'confirmCheckoutSession');
    vi.spyOn(pollModule, 'pollOrderFulfillment').mockResolvedValue('fulfilled');
    const onFulfilled = vi.fn();

    await expect(awaitCheckoutFulfillment('ord_1', null, onFulfilled)).resolves.toBe('fulfilled');
    expect(onFulfilled).toHaveBeenCalledOnce();
  });

  it('does not refresh cart when fulfillment is still pending', async () => {
    vi.spyOn(pollModule, 'pollOrderFulfillment').mockResolvedValue('pending');
    const onFulfilled = vi.fn();

    await expect(awaitCheckoutFulfillment('ord_1', null, onFulfilled)).resolves.toBe('pending');
    expect(onFulfilled).not.toHaveBeenCalled();
  });

  it('polls without confirm when session id is missing', async () => {
    const confirm = vi.spyOn(cartApi, 'confirmCheckoutSession');
    const poll = vi.spyOn(pollModule, 'pollOrderFulfillment').mockResolvedValue('pending');

    await expect(awaitCheckoutFulfillment('ord_1', null)).resolves.toBe('pending');
    expect(confirm).not.toHaveBeenCalled();
    expect(poll).toHaveBeenCalledWith('ord_1');
  });
});