import { Link } from 'react-router-dom';
import type { ProductCard } from '../../api/types';
import { QuickAddToCart } from '../cart/QuickAddToCart';
import './product-card.css';

interface ProductCardViewProps {
  product: ProductCard;
}

const PLATFORM_LABELS: Record<string, string> = {
  pc: 'PC',
  ps5: 'PlayStation 5',
  'xbox-series': 'Xbox Series',
  switch: 'Nintendo Switch',
};

function formatCardEur(cents: number): string {
  const amount = (cents / 100).toFixed(2).replace('.', ',');
  return `€${amount}`;
}

function platformLabel(platform: string): string {
  return PLATFORM_LABELS[platform] ?? platform;
}

function regionClass(region: string): string {
  return region.trim().toLowerCase() === 'global'
    ? 'product-card__region--global'
    : 'product-card__region--restricted';
}

function faceValueLabel(title: string): string | null {
  const match = title.match(/(\d+)\s*(?:€|eur)/i);
  return match ? `${match[1]}€` : null;
}

function PlatformMark({ platform }: { platform: string }) {
  if (platform === 'ps5') {
    return (
      <svg className="product-card__platform-icon" viewBox="0 0 16 16" aria-hidden="true">
        <path
          fill="#fff"
          d="M8 1.2 2.2 4.4v7.2L8 14.8l5.8-3.2V4.4L8 1.2Zm0 1.5 4.2 2.3v1.1L8 8.2 3.8 6.1V5L8 2.7ZM3.6 7.2 7.2 9v4.2L3.6 11V7.2Zm8.8 0V11L8.8 13.2V9l3.6-1.8Z"
        />
      </svg>
    );
  }

  if (platform === 'xbox-series') {
    return (
      <svg className="product-card__platform-icon" viewBox="0 0 16 16" aria-hidden="true">
        <circle cx="8" cy="8" r="6.2" fill="#107c10" />
        <path fill="#fff" d="M4.2 8.6c1.1-1.6 2.4-2.5 3.8-2.5s2.7.9 3.8 2.5c-.9 1.2-2.2 1.9-3.8 1.9s-2.9-.7-3.8-1.9Z" />
      </svg>
    );
  }

  if (platform === 'switch') {
    return (
      <svg className="product-card__platform-icon" viewBox="0 0 16 16" aria-hidden="true">
        <path fill="#e60012" d="M5.2 1.5h2.1v13H5.2A2.7 2.7 0 0 1 2.5 11.8V4.2A2.7 2.7 0 0 1 5.2 1.5Z" />
        <path fill="#00a0e9" d="M8.7 1.5h2.1a2.7 2.7 0 0 1 2.7 2.7v7.6a2.7 2.7 0 0 1-2.7 2.7H8.7v-13Z" />
      </svg>
    );
  }

  return (
    <svg className="product-card__platform-icon" viewBox="0 0 16 16" aria-hidden="true">
      <rect x="1.5" y="3" width="13" height="8.5" rx="1.2" fill="#5b8cff" />
      <path fill="#d7e4ff" d="M6.2 12.8h3.6v1H6.2z" />
    </svg>
  );
}

export function ProductCardView({ product }: ProductCardViewProps) {
  const reference = product.referencePriceCents;
  const hasDiscount = reference != null && reference > product.listingPriceCents;
  const discount = hasDiscount ? Math.round((1 - product.listingPriceCents / reference) * 100) : null;
  const cashbackCents = Math.round(product.listingPriceCents * 0.11);
  const faceValue = faceValueLabel(product.title);

  return (
    <article className="product-card">
      <Link to={`/products/${product.productId}`} className="product-card__media">
        <img src={product.thumbnailUrl} alt="" loading="lazy" width={200} height={250} />
        {faceValue ? <span className="product-card__face">{faceValue}</span> : null}
        <span className="product-card__cashback-pill">
          <svg viewBox="0 0 12 12" aria-hidden="true">
            <path
              fill="currentColor"
              d="M6 1.2a4.8 4.8 0 1 0 0 9.6 4.8 4.8 0 0 0 0-9.6Zm.6 2.1v1.35h1.15v1.1H6.6V7.1h1.15v1.1H6.6v1.35H5.4V8.2H4.25V7.1H5.4V5.75H4.25v-1.1H5.4V3.3h1.2Z"
            />
          </svg>
          Cashback
        </span>
        <span className="product-card__platform">
          <PlatformMark platform={product.platform} />
          <span>{platformLabel(product.platform)}</span>
        </span>
      </Link>
      <div className="product-card__body">
        <h3 className="product-card__title">
          <Link to={`/products/${product.productId}`}>{product.title}</Link>
        </h3>
        <p className={`product-card__region ${regionClass(product.region)}`}>{product.region}</p>
        {hasDiscount && discount !== null ? (
          <p className="product-card__compare">
            <span className="product-card__from">From {formatCardEur(reference!)}</span>
            <span className="product-card__discount">-{discount}%</span>
          </p>
        ) : (
          <p className="product-card__compare">
            <span className="product-card__from-label">From</span>
          </p>
        )}
        <p className="product-card__price">
          <span>{formatCardEur(product.listingPriceCents)}</span>
          <span className="product-card__price-info" aria-hidden="true">
            i
          </span>
        </p>
        <p className="product-card__cashback">Cashback: {formatCardEur(cashbackCents)}</p>
        <QuickAddToCart productId={product.productId} purchasable={product.listingPriceCents > 0} />
      </div>
    </article>
  );
}
