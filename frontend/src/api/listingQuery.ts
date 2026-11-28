import type { ProductListSort } from './types';

export interface ListingQueryState {
  platform: string[];
  region: string[];
  genre: string[];
  minPriceCents?: number;
  maxPriceCents?: number;
  sort: ProductListSort;
  limit: number;
  offset: number;
  collection?: string;
  q?: string;
}

export const PLATFORM_OPTIONS = ['pc', 'ps5', 'xbox-series', 'switch'] as const;
export const REGION_OPTIONS = ['global', 'eu', 'us'] as const;
export const GENRE_OPTIONS = ['action', 'rpg', 'strategy', 'sports', 'adventure'] as const;

export const SORT_OPTIONS: { value: ProductListSort; label: string }[] = [
  { value: 'name_asc', label: 'Name (A–Z)' },
  { value: 'price_asc', label: 'Price: low to high' },
  { value: 'price_desc', label: 'Price: high to low' },
];

export function parseListingSearchParams(search: string): ListingQueryState {
  const params = new URLSearchParams(search);
  const readMulti = (key: string) => params.getAll(key).filter(Boolean);

  const minRaw = params.get('minPriceCents');
  const maxRaw = params.get('maxPriceCents');
  const sortRaw = params.get('sort');
  const limitRaw = params.get('limit');
  const offsetRaw = params.get('offset');

  return {
    platform: readMulti('platform'),
    region: readMulti('region'),
    genre: readMulti('genre'),
    minPriceCents: minRaw ? Number(minRaw) : undefined,
    maxPriceCents: maxRaw ? Number(maxRaw) : undefined,
    sort: (sortRaw as ProductListSort) || 'name_asc',
    limit: limitRaw ? Number(limitRaw) : 24,
    offset: offsetRaw ? Number(offsetRaw) : 0,
    collection: params.get('collection') || undefined,
    q: params.get('q') || undefined,
  };
}

export function buildListingQueryString(state: ListingQueryState, basePath = '/products'): string {
  const params = new URLSearchParams();
  state.platform.forEach((v) => params.append('platform', v));
  state.region.forEach((v) => params.append('region', v));
  state.genre.forEach((v) => params.append('genre', v));
  if (state.minPriceCents !== undefined) params.set('minPriceCents', String(state.minPriceCents));
  if (state.maxPriceCents !== undefined) params.set('maxPriceCents', String(state.maxPriceCents));
  if (state.sort !== 'name_asc') params.set('sort', state.sort);
  if (state.limit !== 24) params.set('limit', String(state.limit));
  if (state.offset > 0) params.set('offset', String(state.offset));
  if (state.collection) params.set('collection', state.collection);
  const qs = params.toString();
  return qs ? `${basePath}?${qs}` : basePath;
}

export function buildApiQueryString(state: ListingQueryState, includeQ = false): string {
  const params = new URLSearchParams();
  state.platform.forEach((v) => params.append('platform', v));
  state.region.forEach((v) => params.append('region', v));
  state.genre.forEach((v) => params.append('genre', v));
  if (state.minPriceCents !== undefined) params.set('minPriceCents', String(state.minPriceCents));
  if (state.maxPriceCents !== undefined) params.set('maxPriceCents', String(state.maxPriceCents));
  if (state.sort !== 'name_asc') params.set('sort', state.sort);
  if (state.limit !== 24) params.set('limit', String(state.limit));
  if (state.offset > 0) params.set('offset', String(state.offset));
  if (state.collection) params.set('collection', state.collection);
  if (includeQ && state.q) params.set('q', state.q);
  return params.toString();
}