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