const STRIPE_HOSTED_CHECKOUT_PREFIX = 'https://checkout.stripe.com/';

export function isStripeHostedCheckoutUrl(url: string): boolean {
  const trimmed = url.trim();
  return trimmed.startsWith(STRIPE_HOSTED_CHECKOUT_PREFIX);
}

/**
 * Validates the URL from POST /checkout-sessions before a full-page redirect.
 */
export function assertStripeHostedCheckoutUrl(url: string | undefined | null): string {
  const trimmed = (url ?? '').trim();
  if (!isStripeHostedCheckoutUrl(trimmed)) {
    throw new Error(
      'The server did not return a Stripe Hosted Checkout URL. Set STRIPE_SECRET_KEY (sk_test_…) in backend/.env.local and restart the API.',
    );
  }

  return trimmed;
}

export function redirectToStripeHostedCheckout(
  url: string,
  navigate: (stripeHostedUrl: string) => void = (target) => {
    window.location.href = target;
  },
): void {
  navigate(assertStripeHostedCheckoutUrl(url));
}