export interface OrderSummary {
  orderId: string;
  placedAt: string;
  status: string;
  totalCents: number;
  lineCount: number;
}

export interface OrderSummaryListResponse {
  items: OrderSummary[];
  total: number;
  limit: number;
  offset: number;
}

export interface OrderLineDetail {
  orderLineId: string;
  productId: string;
  productTitle: string;
  platform: string;
  region: string;
  genre: string;
  sellerName: string;
  offerId: string;
  thumbnailUrl: string;
  quantity: number;
  unitPriceCents: number;
  lineTotalCents: number;
  keys?: string[];
}

export interface OrderDetailResponse {
  order: {
    orderId: string;
    placedAt: string;
    status: string;
    totalCents: number;
    paymentStatus: string;
    fulfillmentStatus: string;
  };
  lines: OrderLineDetail[];
}

import { ensureCsrfToken } from '../auth/session';
import { parseJsonOrThrow } from './problems';

export function fetchOrders(limit = 20, offset = 0): Promise<OrderSummaryListResponse> {
  const query = new URLSearchParams({ limit: String(limit), offset: String(offset) });
  return fetch(`/api/v1/orders?${query}`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  }).then((r) => {
    if (!r.ok) throw new Error('Orders fetch failed');
    return r.json() as Promise<OrderSummaryListResponse>;
  });
}

export function fetchOrderDetail(orderId: string): Promise<OrderDetailResponse> {
  return fetch(`/api/v1/orders/${encodeURIComponent(orderId)}`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  }).then((r) => {
    if (!r.ok) throw new Error('Order fetch failed');
    return r.json() as Promise<OrderDetailResponse>;
  });
}

export interface PendingCheckoutOrder {
  orderId: string;
  status: string;
  placedAt: string;
  totalCents: number;
  lineCount: number;
  paymentStatus: string;
  fulfillmentStatus: string;
  reservationExpiresAt: string | null;
  actions: {
    canContinuePayment: boolean;
    canCancel: boolean;
  };
}

export async function fetchPendingCheckoutOrder(): Promise<PendingCheckoutOrder | null> {
  const response = await fetch('/api/v1/checkout/pending-order', {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
  if (response.status === 204) {
    return null;
  }
  return parseJsonOrThrow<PendingCheckoutOrder>(response);
}

export interface OrderCancelResponse {
  orderId: string;
  status: string;
}

export async function cancelBuyerOrder(orderId: string): Promise<OrderCancelResponse> {
  const token = await ensureCsrfToken();
  const response = await fetch(`/api/v1/orders/${encodeURIComponent(orderId)}/cancel`, {
    method: 'POST',
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'X-CSRF-Token': token,
    },
  });
  return parseJsonOrThrow<OrderCancelResponse>(response);
}