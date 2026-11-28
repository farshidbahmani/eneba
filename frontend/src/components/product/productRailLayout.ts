export const PRODUCT_RAIL_MAX_VISIBLE_DESKTOP = 5;
export const PRODUCT_RAIL_GAP_REM = 0.85;

export interface ProductRailViewport {
  width: number;
}

export function productRailVisibleCount(viewportWidth: number): number {
  if (viewportWidth < 640) {
    return 2;
  }
  if (viewportWidth < 1024) {
    return 3;
  }
  return PRODUCT_RAIL_MAX_VISIBLE_DESKTOP;
}

export function productRailScrollStepPx(
  viewportWidth: number,
  visibleCount: number,
  gapPx: number,
): number {
  const cardWidth = (viewportWidth - (visibleCount - 1) * gapPx) / visibleCount;
  return cardWidth * Math.min(visibleCount, 2) + gapPx;
}

export function productRailNeedsControls(itemCount: number, visibleCount: number): boolean {
  return itemCount > visibleCount;
}