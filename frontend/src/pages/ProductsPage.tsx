import { useCallback, useEffect, useMemo, useState } from 'react';
import { useLocation, useNavigate } from 'react-router-dom';
import { buildApiQueryString, buildListingQueryString, parseListingSearchParams } from '../api/listingQuery';
import { fetchProductList } from '../api/client';
import type { ProductCardListResponse } from '../api/types';
import { ProductCardView } from '../components/product/ProductCardView';
import { StoreListingFilters } from '../components/store/StoreListingFilters';
import { StoreListingPagination } from '../components/store/StoreListingPagination';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import '../components/store/store-listing.css';

const COLLECTION_TITLES: Record<string, string> = {
  deals: 'Deals',
  'best-sellers': 'Best sellers',
  featured: 'Featured',
};

export function ProductsPage() {
  const location = useLocation();
  const navigate = useNavigate();
  const queryState = useMemo(() => parseListingSearchParams(location.search), [location.search]);
  const [data, setData] = useState<ProductCardListResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  const title = queryState.collection
    ? COLLECTION_TITLES[queryState.collection] ?? 'Store'
    : 'All products';

  const load = useCallback(() => {
    setLoading(true);
    setError(null);
    const qs = buildApiQueryString(queryState);
    fetchProductList(qs)
      .then((response) => {
        setData(response);
        setLoading(false);
      })
      .catch(() => {
        setError('Could not load products. Try again in a moment.');
        setLoading(false);
      });
  }, [queryState]);

  useEffect(() => {
    load();
  }, [load]);

  const applyState = (next: ReturnType<typeof parseListingSearchParams>) => {
    navigate(buildListingQueryString({ ...next, offset: 0 }));
  };

  const goToPage = (offset: number) => {
    navigate(buildListingQueryString({ ...queryState, offset }));
  };

  return (
    <div className="store-listing storefront-content-width">
      <header className="store-listing__header">
        <h1 className="store-listing__title">{title}</h1>
        <p className="store-listing__meta">
          {data ? `${data.total} products` : 'Browse game keys with filters and sort'}
        </p>
      </header>

      <div className="store-listing__layout">
        <StoreListingFilters
          state={queryState}
          onChange={applyState}
          showCollection={false}
        />

        <section className="store-listing__results" aria-live="polite">
          {loading && <LoadingState label="Loading products…" />}
          {!loading && error && <ErrorState message={error} onRetry={load} />}
          {!loading && !error && data?.items.length === 0 && (
            <EmptyState message="No products match your filters." />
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