import { Link } from 'react-router-dom';
import { lineEffectiveQuantity, lineUnavailable, type CartLine } from '../../api/cart';
import { formatMoneyEur } from '../../utils/money';

interface CartLineRowProps {
  line: CartLine;
  busy: boolean;
  onQuantityChange: (quantity: number) => void;
  onRemove: () => void;
}

export function CartLineRow({ line, busy, onQuantityChange, onRemove }: CartLineRowProps) {
  const unavailable = lineUnavailable(line);
  const effective = lineEffectiveQuantity(line);

  return (
    <li className={`cart-line${unavailable ? ' cart-line--unavailable' : ''}`}>
      <Link to={`/products/${line.productId}`} className="cart-line__thumb-link" tabIndex={-1} aria-hidden={!line.thumbnailUrl}>
        {line.thumbnailUrl ? (
          <img src={line.thumbnailUrl} alt="" width={72} height={96} className="cart-line__thumb" loading="lazy" />
        ) : (
          <div className="cart-line__thumb cart-line__thumb--placeholder" aria-hidden="true" />
        )}
      </Link>
      <div className="cart-line__body">
        <Link to={`/products/${line.productId}`} className="cart-line__title">
          {line.productTitle ?? 'Product'}
        </Link>
        {line.sellerName ? <p className="cart-line__seller">Sold by {line.sellerName}</p> : null}
        <p className="cart-line__unit">{formatMoneyEur(line.unitPriceCents)} each</p>
        {unavailable ? (
          <p className="cart-line__warn">Currently unavailable — adjust quantity or remove this item.</p>
        ) : (
          <label className="cart-line__qty">
            <span className="sr-only">Quantity for {line.productTitle}</span>
            Qty
            <select
              value={line.quantity}
              disabled={busy}
              onChange={(e) => onQuantityChange(Number(e.target.value))}
            >
              {[1, 2, 3, 4, 5].map((q) => (
                <option key={q} value={q}>
                  {q}
                </option>
              ))}
            </select>
          </label>
        )}
      </div>
      <div className="cart-line__meta">
        <div className="cart-line__total">{formatMoneyEur(line.lineTotalCents)}</div>
        {!unavailable && effective < line.quantity ? (
          <p className="cart-line__stock-note">Only {effective} in stock — total adjusted</p>
        ) : null}
        <button type="button" className="cart-line__remove" disabled={busy} onClick={onRemove}>
          Remove
        </button>
      </div>
    </li>
  );
}