import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import * as ordersApi from '../api/orders';
import { pollOrderFulfillment } from './pollOrderFulfillment';

describe('pollOrderFulfillment', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.restoreAllMocks();
    vi.useRealTimers();
  });

  it('returns fulfilled when order status is fulfilled', async () => {
    vi.spyOn(ordersApi, 'fetchOrderDetail').mockResolvedValue({
      order: {
        orderId: 'ord_1',
        placedAt: '2026-01-01T00:00:00Z',
        status: 'fulfilled',
        totalCents: 1000,
        fulfillmentStatus: 'fulfilled',
        paymentStatus: 'paid',
      },
      lines: [],
    });

    const resultPromise = pollOrderFulfillment('ord_1', 3);
    await vi.runAllTimersAsync();
    await expect(resultPromise).resolves.toBe('fulfilled');
  });

  it('returns failed when payment failed', async () => {
    vi.spyOn(ordersApi, 'fetchOrderDetail').mockResolvedValue({
      order: {
        orderId: 'ord_1',
        placedAt: '2026-01-01T00:00:00Z',
        status: 'pending_payment',
        totalCents: 1000,
        fulfillmentStatus: 'pending',
        paymentStatus: 'failed',
      },
      lines: [],
    });

    const resultPromise = pollOrderFulfillment('ord_1', 2);
    await vi.runAllTimersAsync();
    await expect(resultPromise).resolves.toBe('failed');
  });

  it('returns pending after max attempts without terminal status', async () => {
    vi.spyOn(ordersApi, 'fetchOrderDetail').mockResolvedValue({
      order: {
        orderId: 'ord_1',
        placedAt: '2026-01-01T00:00:00Z',
        status: 'pending_payment',
        totalCents: 1000,
        fulfillmentStatus: 'pending',
        paymentStatus: 'processing',
      },
      lines: [],
    });

    const resultPromise = pollOrderFulfillment('ord_1', 2);
    await vi.runAllTimersAsync();
    await expect(resultPromise).resolves.toBe('pending');
    expect(ordersApi.fetchOrderDetail).toHaveBeenCalledTimes(2);
  });
});