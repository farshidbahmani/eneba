export const HEADER_SEARCH_DEBOUNCE_MS = 300;
export const HEADER_SEARCH_MIN_QUERY_LENGTH = 2;
export const HEADER_SEARCH_SUGGEST_LIMIT = 8;

export type HeaderSearchPanelStatus = 'idle' | 'loading' | 'ready' | 'empty' | 'error';

export function trimmedSearchQuery(raw: string): string {
  return raw.trim();
}

export function canSearchHeader(raw: string): boolean {
  return trimmedSearchQuery(raw).length >= HEADER_SEARCH_MIN_QUERY_LENGTH;
}

export function buildHeaderSearchApiQuery(raw: string): string | null {
  const q = trimmedSearchQuery(raw);
  if (q.length < HEADER_SEARCH_MIN_QUERY_LENGTH) {
    return null;
  }
  const params = new URLSearchParams();
  params.set('q', q);
  params.set('limit', String(HEADER_SEARCH_SUGGEST_LIMIT));
  return params.toString();
}

/** Product indices are `0..itemCount - 1`; `itemCount` is “View all”; `-1` is none. */
export function stepHighlightIndex(current: number, delta: 1 | -1, itemCount: number): number {
  const viewAllIndex = itemCount;
  const min = -1;
  const max = viewAllIndex;
  let next = current + delta;
  if (next < min) {
    next = max;
  }
  if (next > max) {
    next = min;
  }
  return next;
}

export function shouldApplySearchResponse(requestId: number, latestRequestId: number): boolean {
  return requestId === latestRequestId;
}

export function headerSearchResultsPath(raw: string): string {
  const q = trimmedSearchQuery(raw);
  return `/search?q=${encodeURIComponent(q)}`;
}

export function productDetailPath(productId: string): string {
  return `/products/${productId}`;
}