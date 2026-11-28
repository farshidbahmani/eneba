import { cleanup, render, screen } from '@testing-library/react';
import { afterEach, describe, expect, it, vi } from 'vitest';

import { ProductHorizontalRail } from './ProductHorizontalRail';

describe('ProductHorizontalRail', () => {
  afterEach(() => {
    cleanup();
    vi.restoreAllMocks();
  });

  it('shows scroll controls when more than five slots are needed on desktop', () => {
    vi.spyOn(window, 'innerWidth', 'get').mockReturnValue(1200);
    Object.defineProperty(HTMLElement.prototype, 'clientWidth', {
      configurable: true,
      get() {
        return 1000;
      },
    });

    render(
      <ProductHorizontalRail itemCount={8} ariaLabel="Featured">
        {Array.from({ length: 8 }, (_, index) => (
          <div key={index} role="listitem" className="product-rail__item">
            Product {index + 1}
          </div>
        ))}
      </ProductHorizontalRail>,
    );

    expect(screen.getByRole('button', { name: 'Scroll products left' })).toBeInTheDocument();
    expect(screen.getByRole('button', { name: 'Scroll products right' })).toBeInTheDocument();
    expect(screen.getByRole('list', { name: 'Featured' })).toHaveClass('product-rail');
  });
});