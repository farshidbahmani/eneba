import { Link } from 'react-router-dom';
import type { ProductCard } from '../../api/types';
import { EmptyState } from '../ui/EmptyState';
import { ProductCardView } from '../product/ProductCardView';
import { ProductHorizontalRail } from './ProductHorizontalRail';
import './home.css';

interface ProductRailProps {
  title: string | null;
  collectionSlug: string;
  items: ProductCard[];
}

export function ProductRail({ title, collectionSlug, items }: ProductRailProps) {
  const showAllHref = `/products?collection=${encodeURIComponent(collectionSlug)}`;
  const visibleItems = items;

  return (
    <section className="home-section" aria-labelledby={title ? `rail-${collectionSlug}` : undefined}>
      {title ? (
        <div className="home-section__header home-section__header--rail">
          <h2 id={`rail-${collectionSlug}`} className="home-section__title">
            {title}
            <span className="home-section__info" aria-hidden="true">
              i
            </span>
          </h2>
        </div>
      ) : null}
      {items.length === 0 ? (
        <EmptyState message="No products in this collection right now." />
      ) : (
        <>
          <ProductHorizontalRail itemCount={visibleItems.length} ariaLabel={title ?? 'Products'}>
            {visibleItems.map((product) => (
              <div key={product.productId} role="listitem" className="product-rail__item">
                <ProductCardView product={product} />
              </div>
            ))}
          </ProductHorizontalRail>
          <div className="home-section__footer">
            <Link className="home-section__see-all" to={showAllHref}>
              See all
            </Link>
          </div>
        </>
      )}
    </section>
  );
}