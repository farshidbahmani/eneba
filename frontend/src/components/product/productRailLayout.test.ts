import { describe, expect, it } from 'vitest';

import {
  PRODUCT_RAIL_MAX_VISIBLE_DESKTOP,
  productRailNeedsControls,
  productRailScrollStepPx,
  productRailVisibleCount,
} from './productRailLayout';

describe('productRailLayout', () => {
  it('caps visible products at five on desktop', () => {
    expect(productRailVisibleCount(1200)).toBe(PRODUCT_RAIL_MAX_VISIBLE_DESKTOP);
    expect(productRailVisibleCount(1024)).toBe(5);
  });

  it('uses fewer visible slots on tablet and mobile', () => {
    expect(productRailVisibleCount(800)).toBe(3);
    expect(productRailVisibleCount(480)).toBe(2);
  });

  it('shows scroll controls when items exceed visible capacity', () => {
    expect(productRailNeedsControls(6, 5)).toBe(true);
    expect(productRailNeedsControls(5, 5)).toBe(false);
  });

  it('scrolls at least one card width per step', () => {
    const step = productRailScrollStepPx(1000, 5, 12);
    expect(step).toBeGreaterThan(180);
  });
});