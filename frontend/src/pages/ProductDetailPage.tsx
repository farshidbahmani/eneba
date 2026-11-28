import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import { fetchProductDetail } from '../api/client';
import type { ProductDetailResponse } from '../api/types';
import { ErrorState } from '../components/ui/ErrorState';
import { LoadingState } from '../components/ui/LoadingState';
import { AddToCartButton } from '../components/cart/AddToCartButton';
import { formatMoneyEur } from '../utils/money';
import '../components/store/product-detail.css';

export function ProductDetailPage() {
  const { productId } = useParams<{ productId: string }>();
  const [data, setData] = useState<ProductDetailResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (!productId) return;
    setLoading(true);
    fetchProductDetail(productId)
      .then((response) => {
        setData(response);
        setError(null);
        setLoading(false);
      })
      .catch(() => {
        setError('Product not found or unavailable.');
        setLoading(false);
      });
  }, [productId]);

  if (loading) return <LoadingState label="Loading product…" />;
  if (error || !data) return <ErrorState message={error ?? 'Product unavailable.'} />;

  const { product, offers } = data;

  return (
    <article className="pdp storefront-content-width">
      <div className="pdp__hero">
        <img className="pdp__cover" src={product.fullCoverUrl} alt="" width={320} height={400} />
        <div className="pdp__summary">
          <p className="pdp__eyebrow">
            {product.platform} · {product.region} · {product.genre}
          </p>
          <h1 className="pdp__title">{product.title}</h1>
          <p className="pdp__description">{product.description}</p>
          <dl className="pdp__meta">
            <div>
              <dt>Publisher</dt>
              <dd>{product.publisher}</dd>
            </div>
            {product.developer ? (
              <div>
                <dt>Developer</dt>
                <dd>{product.developer}</dd>
              </div>
            ) : null}
            <div>
              <dt>Release</dt>
              <dd>{product.releaseDate}</dd>
            </div>
          </dl>
        </div>
      </div>

      <section className="pdp__offers" aria-labelledby="pdp-offers-heading">
        <h2 id="pdp-offers-heading">Seller offers</h2>
        {offers.length === 0 ? (
          <p className="pdp__empty-offers">No offers available right now.</p>
        ) : (
          <ul className="pdp__offer-list">
            {offers.map((offer) => (
              <li key={offer.offerId} className="pdp__offer">
                <span className="pdp__seller">{offer.sellerName}</span>
                <span className="pdp__price">{formatMoneyEur(offer.priceCents)}</span>
                <span
                  className={
                    offer.availability === 'in_stock' ? 'pdp__stock pdp__stock--in' : 'pdp__stock'
                  }
                >
                  {offer.availability === 'in_stock' ? 'In stock' : 'Out of stock'}
                </span>
                <AddToCartButton
                  offerId={offer.offerId}
                  disabled={offer.availability !== 'in_stock'}
                  label={offer.availability === 'in_stock' ? 'Add to cart' : 'Out of stock'}
                />
              </li>
            ))}
          </ul>
        )}
      </section>
    </article>
  );
}