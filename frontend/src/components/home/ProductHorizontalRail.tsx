import { useCallback, useEffect, useRef, useState, type ReactNode } from 'react';

import {
  productRailNeedsControls,
  productRailScrollStepPx,
  productRailVisibleCount,
} from '../product/productRailLayout';

interface ProductHorizontalRailProps {
  children: ReactNode;
  itemCount: number;
  ariaLabel?: string;
}

export function ProductHorizontalRail({ children, itemCount, ariaLabel }: ProductHorizontalRailProps) {
  const trackRef = useRef<HTMLDivElement>(null);
  const [canScrollBack, setCanScrollBack] = useState(false);
  const [canScrollForward, setCanScrollForward] = useState(false);
  const [showControls, setShowControls] = useState(false);

  const updateScrollState = useCallback(() => {
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const viewportWidth = track.clientWidth;
    const visible = productRailVisibleCount(viewportWidth);
    setShowControls(productRailNeedsControls(itemCount, visible));
    const maxScroll = track.scrollWidth - track.clientWidth;
    setCanScrollBack(track.scrollLeft > 4);
    setCanScrollForward(track.scrollLeft < maxScroll - 4);
  }, [itemCount]);

  useEffect(() => {
    updateScrollState();
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const observer = new ResizeObserver(updateScrollState);
    observer.observe(track);
    track.addEventListener('scroll', updateScrollState, { passive: true });
    return () => {
      observer.disconnect();
      track.removeEventListener('scroll', updateScrollState);
    };
  }, [updateScrollState, itemCount]);

  const scroll = (direction: -1 | 1) => {
    const track = trackRef.current;
    if (!track) {
      return;
    }
    const gapPx = parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap || '0');
    const step = productRailScrollStepPx(track.clientWidth, productRailVisibleCount(track.clientWidth), gapPx);
    track.scrollBy({ left: direction * step, behavior: 'smooth' });
  };

  return (
    <div className="product-rail-scroll">
      {showControls ? (
        <button
          type="button"
          className="product-rail-scroll__btn product-rail-scroll__btn--prev"
          aria-label="Scroll products left"
          disabled={!canScrollBack}
          onClick={() => scroll(-1)}
        >
          ‹
        </button>
      ) : null}
      <div
        ref={trackRef}
        className="product-rail"
        role="list"
        aria-label={ariaLabel}
      >
        {children}
      </div>
      {showControls ? (
        <button
          type="button"
          className="product-rail-scroll__btn product-rail-scroll__btn--next"
          aria-label="Scroll products right"
          disabled={!canScrollForward}
          onClick={() => scroll(1)}
        >
          ›
        </button>
      ) : null}
    </div>
  );
}