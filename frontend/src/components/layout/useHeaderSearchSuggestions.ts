import { useEffect, useRef, useState } from 'react';
import { fetchProductSearch } from '../../api/client';
import type { ProductCard } from '../../api/types';
import {
  buildHeaderSearchApiQuery,
  HEADER_SEARCH_DEBOUNCE_MS,
  type HeaderSearchPanelStatus,
  shouldApplySearchResponse,
} from './headerSearchAutocomplete';

export type SearchSuggestionsFetcher = (
  query: string,
  init?: RequestInit,
) => ReturnType<typeof fetchProductSearch>;

interface UseHeaderSearchSuggestionsOptions {
  query: string;
  enabled: boolean;
  fetcher?: SearchSuggestionsFetcher;
}

export function useHeaderSearchSuggestions({
  query,
  enabled,
  fetcher = fetchProductSearch,
}: UseHeaderSearchSuggestionsOptions) {
  const [items, setItems] = useState<ProductCard[]>([]);
  const [status, setStatus] = useState<HeaderSearchPanelStatus>('idle');
  const latestRequestId = useRef(0);
  const abortController = useRef<AbortController | null>(null);

  useEffect(() => {
    abortController.current?.abort();
    abortController.current = null;

    if (!enabled) {
      setItems([]);
      setStatus('idle');
      return;
    }

    const apiQuery = buildHeaderSearchApiQuery(query);
    if (!apiQuery) {
      setItems([]);
      setStatus('idle');
      return;
    }

    const debounceHandle = window.setTimeout(() => {
      abortController.current?.abort();
      const controller = new AbortController();
      abortController.current = controller;
      const requestId = ++latestRequestId.current;
      setItems([]);
      setStatus('loading');

      fetcher(apiQuery, { signal: controller.signal })
        .then((response) => {
          if (!shouldApplySearchResponse(requestId, latestRequestId.current)) {
            return;
          }
          if (response.items.length === 0) {
            setItems([]);
            setStatus('empty');
            return;
          }
          setItems(response.items);
          setStatus('ready');
        })
        .catch((error: unknown) => {
          if (error instanceof DOMException && error.name === 'AbortError') {
            return;
          }
          if (error instanceof Error && error.name === 'AbortError') {
            return;
          }
          if (!shouldApplySearchResponse(requestId, latestRequestId.current)) {
            return;
          }
          setItems([]);
          setStatus('error');
        });
    }, HEADER_SEARCH_DEBOUNCE_MS);

    return () => {
      window.clearTimeout(debounceHandle);
      abortController.current?.abort();
    };
  }, [enabled, fetcher, query]);

  const panelOpen = enabled && status !== 'idle';

  return { items, status, panelOpen };
}