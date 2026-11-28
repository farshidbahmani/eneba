import { normalizeStorefrontShell } from './normalizeShellFooter';
import type {
  HomepageResponse,
  ProductCardListResponse,
  ProductDetailResponse,
  StorefrontMetaResponse,
  StorefrontShellResponse,
} from './types';

async function getJson<T>(path: string, init?: RequestInit): Promise<T> {
  const response = await fetch(path, {
    cache: 'no-store',
    credentials: 'include',
    headers: { Accept: 'application/json' },
    ...init,
  });

  if (!response.ok) {
    throw new Error(`Request failed: ${response.status} ${response.statusText}`);
  }

  return response.json() as Promise<T>;
}

export async function fetchStorefrontShell(): Promise<StorefrontShellResponse> {
  const payload = await getJson<StorefrontShellResponse>('/api/v1/storefront/shell');
  return normalizeStorefrontShell(payload);
}

export function fetchStorefrontShellRevision(): Promise<{ revision: number }> {
  return getJson<{ revision: number }>('/api/v1/storefront/shell/revision');
}

export function fetchStorefrontMeta(): Promise<StorefrontMetaResponse> {
  return getJson<StorefrontMetaResponse>('/api/v1/storefront/meta');
}

export function fetchHomepage(): Promise<HomepageResponse> {
  return getJson<HomepageResponse>('/api/v1/homepage');
}

export function fetchProductList(query: string): Promise<ProductCardListResponse> {
  const path = query ? `/api/v1/products?${query}` : '/api/v1/products';
  return getJson<ProductCardListResponse>(path);
}

export function fetchProductSearch(
  query: string,
  init?: RequestInit,
): Promise<ProductCardListResponse> {
  return getJson<ProductCardListResponse>(`/api/v1/search/products?${query}`, init);
}

export function fetchProductDetail(productId: string): Promise<ProductDetailResponse> {
  return getJson<ProductDetailResponse>(`/api/v1/products/${encodeURIComponent(productId)}`);
}