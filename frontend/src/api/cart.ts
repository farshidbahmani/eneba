import { ensureCsrfToken } from '../auth/session';
import { parseJsonOrThrow } from './problems';

export interface CartLine {
  offerId: string;
  productId?: string;
  productTitle?: string;
  sellerName?: string;
  thumbnailUrl?: string;
  quantity: number;
  unitPriceCents: number;
  lineTotalCents: number;
}

export interface CartResponse {
  lines: CartLine[];
  subtotalCents: number;
}

export interface CheckoutReviewResponse {
  reviewId: string;
  expiresAt: string;
  snapshotHash: string;
  lines: CartLine[];
  subtotalCents: number;
  totalCents: number;
}

export interface CheckoutCommitResponse {
  orderId: string;
  status: string;
  totalCents: number;
}

export interface CheckoutSessionResponse {
  checkoutSessionId: string;
  checkoutUrl: string;
}

export function cartItemCount(cart: CartResponse | null): number {
  if (!cart) return 0;
  return cart.lines.reduce((sum, line) => sum + line.quantity, 0);
}

export function lineEffectiveQuantity(line: CartLine): number {
  if (line.unitPriceCents <= 0) return 0;
  return Math.min(line.quantity, Math.round(line.lineTotalCents / line.unitPriceCents) || 0);
}

export function lineUnavailable(line: CartLine): boolean {
  return line.quantity > 0 && lineEffectiveQuantity(line) === 0;
}

async function mutateJson<T>(path: string, method: string, body?: object): Promise<T> {
  const token = await ensureCsrfToken();
  const response = await fetch(path, {
    method,
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': token,
    },
    body: body ? JSON.stringify(body) : undefined,
  });
  return parseJsonOrThrow<T>(response);
}

export function fetchCart(): Promise<CartResponse> {
  return fetch('/api/v1/cart', { credentials: 'include', headers: { Accept: 'application/json' } }).then((r) =>
    parseJsonOrThrow<CartResponse>(r),
  );
}

export function addCartLine(offerId: string, quantity: number): Promise<CartResponse> {
  return mutateJson('/api/v1/cart/lines', 'POST', { offerId, quantity });
}

export function updateCartLine(offerId: string, quantity: number): Promise<CartResponse> {
  return mutateJson(`/api/v1/cart/lines/${encodeURIComponent(offerId)}`, 'PATCH', { quantity });
}

export function removeCartLine(offerId: string): Promise<CartResponse> {
  return mutateJson(`/api/v1/cart/lines/${encodeURIComponent(offerId)}`, 'DELETE');
}

export function createCheckoutReview(): Promise<CheckoutReviewResponse> {
  return mutateJson('/api/v1/checkout/reviews', 'POST');
}

export function commitCheckoutReview(reviewId: string): Promise<CheckoutCommitResponse> {
  return mutateJson(`/api/v1/checkout/reviews/${encodeURIComponent(reviewId)}/commit`, 'POST');
}

export function createCheckoutSession(orderId: string): Promise<CheckoutSessionResponse> {
  return mutateJson(`/api/v1/orders/${encodeURIComponent(orderId)}/checkout-sessions`, 'POST');
}

export interface CheckoutSessionConfirmResponse {
  orderId: string;
  status: string;
  paymentStatus: string;
  fulfillmentStatus: string;
}

export function confirmCheckoutSession(
  orderId: string,
  checkoutSessionId: string,
): Promise<CheckoutSessionConfirmResponse> {
  return mutateJson(`/api/v1/orders/${encodeURIComponent(orderId)}/checkout-sessions/confirm`, 'POST', {
    checkoutSessionId,
  });
}

export function cartEffectiveSubtotal(cart: CartResponse): number {
  return cart.lines.reduce((sum, line) => sum + line.lineTotalCents, 0);
}

export function cartHasUnavailableItems(cart: CartResponse): boolean {
  return cart.lines.some((line) => lineUnavailable(line));
}

export function cartCanCheckout(cart: CartResponse): boolean {
  return cart.lines.length > 0 && cartEffectiveSubtotal(cart) > 0 && !cartHasUnavailableItems(cart);
}