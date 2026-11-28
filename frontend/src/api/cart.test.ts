import { describe, expect, it } from 'vitest';

import {
  cartCanCheckout,
  cartEffectiveSubtotal,
  cartHasUnavailableItems,
  type CartLine,
  type CartResponse,
  lineEffectiveQuantity,
  lineUnavailable,
} from './cart';

function line(overrides: Partial<CartLine>): CartLine {
  return {
    offerId: '00000000-0000-4000-8000-000000000001',
    quantity: 1,
    unitPriceCents: 1000,
    lineTotalCents: 1000,
    ...overrides,
  };
}

describe('cart checkout guards', () => {
  it('treats zero-priced lines as unavailable', () => {
    const unavailable = line({ unitPriceCents: 0, lineTotalCents: 0, quantity: 2 });
    expect(lineEffectiveQuantity(unavailable)).toBe(0);
    expect(lineUnavailable(unavailable)).toBe(true);
  });

  it('caps effective quantity when stock reduced line total', () => {
    const partial = line({ quantity: 3, unitPriceCents: 500, lineTotalCents: 500 });
    expect(lineEffectiveQuantity(partial)).toBe(1);
    expect(lineUnavailable(partial)).toBe(false);
  });

  it('blocks checkout for empty cart or unavailable lines', () => {
    const empty: CartResponse = { lines: [], subtotalCents: 0 };
    expect(cartCanCheckout(empty)).toBe(false);

    const bad: CartResponse = {
      lines: [line({ unitPriceCents: 0, lineTotalCents: 0 })],
      subtotalCents: 0,
    };
    expect(cartHasUnavailableItems(bad)).toBe(true);
    expect(cartCanCheckout(bad)).toBe(false);

    const ok: CartResponse = {
      lines: [line({ quantity: 1, lineTotalCents: 1000 })],
      subtotalCents: 1000,
    };
    expect(cartEffectiveSubtotal(ok)).toBe(1000);
    expect(cartCanCheckout(ok)).toBe(true);
  });
});