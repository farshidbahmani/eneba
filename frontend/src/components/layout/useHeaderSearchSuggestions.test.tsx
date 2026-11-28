import { act, renderHook } from '@testing-library/react';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { ProductCardListResponse } from '../../api/types';
import { HEADER_SEARCH_DEBOUNCE_MS } from './headerSearchAutocomplete';
import { useHeaderSearchSuggestions } from './useHeaderSearchSuggestions';

const sampleProduct = {
  productId: '00000000-0000-4000-8000-000000000001',
  title: 'Sample Game',
  thumbnailUrl: 'https://example.com/t.jpg',
  listingPriceCents: 1999,
  platform: 'pc',
  region: 'global',
  isDeal: false,
};

function deferred<T>() {
  let resolve!: (value: T) => void;
  const promise = new Promise<T>((res) => {
    resolve = res;
  });
  return { promise, resolve };
}

async function flushDebounce() {
  await act(async () => {
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await Promise.resolve();
  });
}

describe('useHeaderSearchSuggestions', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('debounces API calls', async () => {
    const fetcher = vi.fn().mockResolvedValue({ items: [], total: 0, limit: 8, offset: 0 });
    const { rerender } = renderHook(
      ({ query }) =>
        useHeaderSearchSuggestions({
          query,
          enabled: true,
          fetcher,
        }),
      { initialProps: { query: 'ze' } },
    );

    await act(async () => {
      vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS - 1);
    });
    expect(fetcher).not.toHaveBeenCalled();

    rerender({ query: 'zel' });
    await flushDebounce();
    expect(fetcher).toHaveBeenCalledTimes(1);
    expect(fetcher).toHaveBeenCalledWith('q=zel&limit=8', expect.objectContaining({ signal: expect.any(AbortSignal) }));
  });

  it('ignores stale responses', async () => {
    const first = deferred<ProductCardListResponse>();
    const second = deferred<ProductCardListResponse>();
    const fetcher = vi
      .fn()
      .mockImplementationOnce(() => first.promise)
      .mockImplementationOnce(() => second.promise);

    const { rerender, result } = renderHook(
      ({ query }) =>
        useHeaderSearchSuggestions({
          query,
          enabled: true,
          fetcher,
        }),
      { initialProps: { query: 'ze' } },
    );

    await flushDebounce();
    expect(fetcher).toHaveBeenCalledTimes(1);

    rerender({ query: 'zel' });
    await flushDebounce();
    expect(fetcher).toHaveBeenCalledTimes(2);

    await act(async () => {
      second.resolve({
        items: [sampleProduct],
        total: 1,
        limit: 8,
        offset: 0,
      });
      await Promise.resolve();
    });
    expect(result.current.status).toBe('ready');

    await act(async () => {
      first.resolve({
        items: [{ ...sampleProduct, productId: 'stale', title: 'Stale' }],
        total: 1,
        limit: 8,
        offset: 0,
      });
      await Promise.resolve();
    });
    expect(result.current.items[0]?.productId).toBe(sampleProduct.productId);
  });

  it('surfaces API failures', async () => {
    const fetcher = vi.fn().mockRejectedValue(new Error('Request failed: 503'));
    const { result } = renderHook(() =>
      useHeaderSearchSuggestions({
        query: 'zel',
        enabled: true,
        fetcher,
      }),
    );

    await flushDebounce();
    expect(result.current.status).toBe('error');
  });
});