import { describe, expect, it } from 'vitest';

import { readApiError } from './problems';

describe('readApiError', () => {
  it('preserves pendingOrderId from problem+json', async () => {
    const response = new Response(
      JSON.stringify({
        type: 'https://api.example.test/problems/order/pending-payment',
        title: 'Pending payment order exists',
        status: 409,
        detail: 'Complete or cancel your pending order before starting a new checkout.',
        pendingOrderId: '11111111-1111-4111-8111-111111111111',
      }),
      {
        status: 409,
        headers: { 'content-type': 'application/problem+json' },
      },
    );

    const error = await readApiError(response);
    expect(error.extensions.pendingOrderId).toBe('11111111-1111-4111-8111-111111111111');
  });
});