import { useCallback, useEffect, useMemo, useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { buildApiQueryString, parseListingSearchParams } from '../api/listingQuery';
import { fetchProductSearch } from '../api/client';
import type { ProductCardListResponse } from '../api/types';
import { ProductCardView } from '../components/product/ProductCardView';
import { StoreListingFilters } from '../components/store/StoreListingFilters';
import { StoreListingPagination } from '../components/store/StoreListingPagination';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import '../components/store/store-listing.css';

export function SearchPage() {
  const location = useLocation();
  const navigate = useNavigate();
  const queryState = useMemo(() => parseListingSearchParams(location.search), [location.search]);
  const q = queryState.q?.trim() ?? '';
  const [data, setData] = useState<ProductCardListResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(() => {
    if (q.length < 2) {
      setData(null);
      setLoading(false);
      setError(q.length > 0 ? 'Enter at least 2 characters to search.' : null);
      return;
    }

    setLoading(true);
    setError(null);
    const qs = buildApiQueryString({ ...queryState, q }, true);
    fetchProductSearch(qs)
      .then((response) => {
        setData(response);
        setLoading(false);
      })
      .catch(() => {
        setError('Search is unavailable right now.');
        setLoading(false);
      });
  }, [q, queryState]);

  useEffect(() => {
    load();
  }, [load]);

  const applyFilters = (next: ReturnType<typeof parseListingSearchParams>) => {
    const params = new URLSearchParams();
    if (q) params.set('q', q);
    next.platform.forEach((v) => params.append('platform', v));
    next.region.forEach((v) => params.append('region', v));
    next.genre.forEach((v) => params.append('genre', v));
    if (next.minPriceCents !== undefined) params.set('minPriceCents', String(next.minPriceCents));
    if (next.maxPriceCents !== undefined) params.set('maxPriceCents', String(next.maxPriceCents));
    if (next.sort !== 'name_asc') params.set('sort', next.sort);
    navigate(`/search?${params.toString()}`);
  };

  const goToPage = (offset: number) => {
    const params = new URLSearchParams(location.search);
    if (offset > 0) params.set('offset', String(offset));
    else params.delete('offset');
    navigate(`/search?${params.toString()}`);
  };

  return (
    <div className="store-listing storefront-content-width">
      <header className="store-listing__header">
        <h1 className="store-listing__title">Search</h1>
        {q && <p className="store-listing__meta">Results for “{q}”{data ? ` · ${data.total} found` : ''}</p>}
      </header>

      <div className="store-listing__layout">
        <StoreListingFilters state={queryState} onChange={applyFilters} showCollection={false} />

        <section className="store-listing__results" aria-live="polite">
          {loading && <LoadingState label="Searching…" />}
          {!loading && error && <ErrorState message={error} onRetry={load} />}
          {!loading && !error && !q && <EmptyState message="Use the header search to find games." />}
          {!loading && !error && q && data?.items.length === 0 && (
            <EmptyState message="No products matched your search." />
          )}
          {!loading && !error && data && data.items.length > 0 && (
            <>
              <div className="store-listing__grid">
                {data.items.map((product) => (
                  <ProductCardView key={product.productId} product={product} />
                ))}
              </div>
              <StoreListingPagination
                total={data.total}
                limit={data.limit}
                offset={data.offset}
                onPageChange={goToPage}
              />
            </>
          )}
        </section>
      </div>
    </div>
  );
}