import { describe, expect, it, vi } from 'vitest';

import {
  assertStripeHostedCheckoutUrl,
  isStripeHostedCheckoutUrl,
  redirectToStripeHostedCheckout,
} from './stripeHostedCheckout';

describe('stripeHostedCheckout', () => {
  it('accepts official Stripe hosted checkout URLs', () => {
    const url = 'https://checkout.stripe.com/c/pay/cs_test_abc123';
    expect(isStripeHostedCheckoutUrl(url)).toBe(true);
    expect(assertStripeHostedCheckoutUrl(url)).toBe(url);
  });

  it('rejects local success page URLs from the test gateway', () => {
    expect(() =>
      assertStripeHostedCheckoutUrl('http://localhost:5173/checkout/success?orderId=x&session_id=cs_test_x'),
    ).toThrow(/Stripe Hosted Checkout URL/);
  });

  it('rejects empty URLs', () => {
    expect(() => assertStripeHostedCheckoutUrl('')).toThrow(/Stripe Hosted Checkout URL/);
  });

  it('redirectToStripeHostedCheckout navigates with the Stripe URL', () => {
    const navigate = vi.fn();

    redirectToStripeHostedCheckout('https://checkout.stripe.com/c/pay/cs_test_xyz', navigate);

    expect(navigate).toHaveBeenCalledWith('https://checkout.stripe.com/c/pay/cs_test_xyz');
  });
});