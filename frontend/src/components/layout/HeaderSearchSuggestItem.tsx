import type { ProductCard } from '../../api/types';

function formatListingEur(cents: number): string {
  const amount = (cents / 100).toFixed(2).replace('.', ',');
  return `€${amount}`;
}

interface HeaderSearchSuggestItemProps {
  product: ProductCard;
  active: boolean;
  id: string;
  onSelect: (productId: string) => void;
}

export function HeaderSearchSuggestItem({
  product,
  active,
  id,
  onSelect,
}: HeaderSearchSuggestItemProps) {
  const reference = product.referencePriceCents;
  const hasDiscount = reference != null && reference > product.listingPriceCents;

  return (
    <li
      id={id}
      role="option"
      aria-selected={active}
      className={active ? 'header-search__option header-search__option--active' : 'header-search__option'}
    >
      <button
        type="button"
        className="header-search__option-button"
        onMouseDown={(event) => event.preventDefault()}
        onClick={() => onSelect(product.productId)}
      >
        <span className="header-search__option-media">
          <img src={product.thumbnailUrl} alt="" width={40} height={50} loading="lazy" />
        </span>
        <span className="header-search__option-body">
          <span className="header-search__option-title">{product.title}</span>
          <span className="header-search__option-price">
            {hasDiscount ? (
              <>
                <span className="header-search__option-from">From {formatListingEur(reference!)}</span>
                <span className="header-search__option-amount">{formatListingEur(product.listingPriceCents)}</span>
              </>
            ) : (
              <span className="header-search__option-amount">{formatListingEur(product.listingPriceCents)}</span>
            )}
          </span>
        </span>
      </button>
    </li>
  );
}