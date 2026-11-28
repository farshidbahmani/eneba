import { cleanup, render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { MemoryRouter, useLocation } from 'react-router-dom';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import type { ProductCardListResponse } from '../../api/types';
import { HEADER_SEARCH_DEBOUNCE_MS } from './headerSearchAutocomplete';
import { HeaderSearch } from './HeaderSearch';

vi.mock('../../api/client', () => ({
  fetchProductSearch: vi.fn(),
}));

import { fetchProductSearch } from '../../api/client';

const mockFetch = vi.mocked(fetchProductSearch);

const sampleResponse: ProductCardListResponse = {
  items: [
    {
      productId: '00000000-0000-4000-8000-000000000099',
      title: 'Zelda Adventure',
      thumbnailUrl: 'https://example.com/z.jpg',
      listingPriceCents: 2999,
      platform: 'switch',
      region: 'global',
      isDeal: true,
    },
  ],
  total: 1,
  limit: 8,
  offset: 0,
};

function LocationProbe() {
  const location = useLocation();
  return <div data-testid="location">{location.pathname + location.search}</div>;
}

function renderHeaderSearch() {
  return render(
    <MemoryRouter>
      <HeaderSearch />
      <LocationProbe />
    </MemoryRouter>,
  );
}

describe('HeaderSearch autocomplete', () => {
  beforeEach(() => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    mockFetch.mockReset();
  });

  afterEach(() => {
    cleanup();
    vi.useRealTimers();
  });

  function input() {
    return screen.getByLabelText('Search');
  }

  it('shows empty-results state', async () => {
    mockFetch.mockResolvedValue({ items: [], total: 0, limit: 8, offset: 0 });
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    await user.type(input(), 'zz');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);

    expect(await screen.findByText('No products matched your search.')).toBeInTheDocument();
  });

  it('navigates to product when a suggestion is chosen', async () => {
    mockFetch.mockResolvedValue(sampleResponse);
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    await user.type(input(), 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('Zelda Adventure');

    await user.click(screen.getByRole('button', { name: /zelda adventure/i }));
    expect(screen.getByTestId('location')).toHaveTextContent('/products/00000000-0000-4000-8000-000000000099');
  });

  it('navigates to search results via view all and Enter', async () => {
    mockFetch.mockResolvedValue(sampleResponse);
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    const searchInput = input();
    await user.type(searchInput, 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('View all results');

    await user.click(screen.getByRole('button', { name: 'View all results' }));
    expect(screen.getByTestId('location')).toHaveTextContent('/search?q=zel');

    await user.click(searchInput);
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('View all results');
    await user.keyboard('{Enter}');
    expect(screen.getByTestId('location')).toHaveTextContent('/search?q=zel');
  });

  it('supports keyboard highlight and selection', async () => {
    mockFetch.mockResolvedValue(sampleResponse);
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    const searchInput = input();
    await user.type(searchInput, 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('Zelda Adventure');

    await user.keyboard('{ArrowDown}{Enter}');
    await waitFor(() =>
      expect(screen.getByTestId('location')).toHaveTextContent('/products/00000000-0000-4000-8000-000000000099'),
    );
  });

  it('closes on Escape and outside click', async () => {
    mockFetch.mockResolvedValue(sampleResponse);
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    await user.type(input(), 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('View all results');

    await user.keyboard('{Escape}');
    expect(screen.queryByRole('listbox')).not.toBeInTheDocument();

    const searchInput = input();
    await user.click(searchInput);
    await user.clear(searchInput);
    await user.type(searchInput, 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);
    await screen.findByText('View all results');

    await user.click(document.body);
    expect(screen.queryByRole('listbox')).not.toBeInTheDocument();
  });

  it('shows API failure state', async () => {
    mockFetch.mockRejectedValue(new Error('Request failed: 503'));
    const user = userEvent.setup({ advanceTimers: vi.advanceTimersByTime });
    renderHeaderSearch();

    await user.type(input(), 'zel');
    vi.advanceTimersByTime(HEADER_SEARCH_DEBOUNCE_MS);

    expect(await screen.findByText('Search is unavailable right now.')).toBeInTheDocument();
  });
});