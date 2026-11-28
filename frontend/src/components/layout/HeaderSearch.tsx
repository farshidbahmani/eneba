import { useCallback, useEffect, useId, useRef, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useDismissible } from '../../hooks/useDismissible';
import {
  canSearchHeader,
  headerSearchResultsPath,
  productDetailPath,
  stepHighlightIndex,
  trimmedSearchQuery,
} from './headerSearchAutocomplete';
import { HeaderSearchSuggestItem } from './HeaderSearchSuggestItem';
import { useHeaderSearchSuggestions } from './useHeaderSearchSuggestions';

export function HeaderSearch() {
  const navigate = useNavigate();
  const listboxId = useId();
  const inputRef = useRef<HTMLInputElement>(null);
  const [query, setQuery] = useState('');
  const [focused, setFocused] = useState(false);
  const [highlightIndex, setHighlightIndex] = useState(-1);

  const enabled = focused && canSearchHeader(query);
  const { items, status } = useHeaderSearchSuggestions({ query, enabled });

  const closePanel = useCallback(() => {
    setFocused(false);
    setHighlightIndex(-1);
    inputRef.current?.blur();
  }, []);

  const { rootRef } = useDismissible<HTMLFormElement>({
    open: focused,
    onOpenChange: (next) => {
      if (!next) {
        closePanel();
      } else {
        setFocused(true);
      }
    },
    scopeId: 'header-search',
  });

  const goToSearchResults = useCallback(() => {
    const trimmed = trimmedSearchQuery(query);
    if (trimmed.length < 2) {
      return;
    }
    closePanel();
    navigate(headerSearchResultsPath(query));
  }, [closePanel, navigate, query]);

  const goToProduct = useCallback(
    (productId: string) => {
      closePanel();
      setQuery('');
      navigate(productDetailPath(productId));
    },
    [closePanel, navigate],
  );

  useEffect(() => {
    setHighlightIndex(-1);
  }, [query, items.length]);

  const handleSubmit = (event: React.FormEvent) => {
    event.preventDefault();
    if (highlightIndex >= 0 && highlightIndex < items.length) {
      goToProduct(items[highlightIndex].productId);
      return;
    }
    if (highlightIndex === items.length) {
      goToSearchResults();
      return;
    }
    goToSearchResults();
  };

  const handleKeyDown = (event: React.KeyboardEvent<HTMLInputElement>) => {
    if (event.key === 'Escape') {
      event.preventDefault();
      closePanel();
      return;
    }

    if (!dropdownVisible || items.length === 0) {
      if (event.key === 'Enter') {
        event.preventDefault();
        goToSearchResults();
      }
      return;
    }

    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      const delta = event.key === 'ArrowDown' ? 1 : -1;
      setHighlightIndex((current) => stepHighlightIndex(current, delta, items.length));
      return;
    }

    if (event.key === 'Enter') {
      event.preventDefault();
      if (highlightIndex >= 0 && highlightIndex < items.length) {
        goToProduct(items[highlightIndex].productId);
        return;
      }
      goToSearchResults();
    }
  };

  const dropdownVisible = focused && canSearchHeader(query);
  const activeDescendant =
    highlightIndex >= 0 && highlightIndex < items.length
      ? `${listboxId}-option-${highlightIndex}`
      : highlightIndex === items.length
        ? `${listboxId}-view-all`
        : undefined;

  return (
    <form
      ref={rootRef}
      className="header-search"
      role="search"
      onSubmit={handleSubmit}
    >
      <label className="sr-only" htmlFor="header-search-input">
        Search
      </label>
      <span className="header-search__icon" aria-hidden="true">
        <SearchIcon />
      </span>
      <input
        ref={inputRef}
        id="header-search-input"
        className="header-search__input"
        type="search"
        name="q"
        role="combobox"
        aria-expanded={dropdownVisible}
        aria-controls={dropdownVisible ? listboxId : undefined}
        aria-activedescendant={activeDescendant}
        aria-autocomplete="list"
        placeholder="Search for games, top-ups and more"
        autoComplete="off"
        value={query}
        onChange={(event) => setQuery(event.target.value)}
        onFocus={() => setFocused(true)}
        onKeyDown={handleKeyDown}
      />
      {dropdownVisible ? (
        <div className="header-search__panel" role="presentation">
          {status === 'loading' || status === 'idle' ? (
            <p className="header-search__status" role="status">
              Searching…
            </p>
          ) : null}
          {status === 'error' ? (
            <p className="header-search__status header-search__status--error" role="alert">
              Search is unavailable right now.
            </p>
          ) : null}
          {status === 'empty' ? (
            <p className="header-search__status">No products matched your search.</p>
          ) : null}
          {status === 'ready' && items.length > 0 ? (
            <ul id={listboxId} className="header-search__listbox" role="listbox" aria-label="Search suggestions">
              {items.map((product, index) => (
                <HeaderSearchSuggestItem
                  key={product.productId}
                  id={`${listboxId}-option-${index}`}
                  product={product}
                  active={highlightIndex === index}
                  onSelect={goToProduct}
                />
              ))}
              <li
                id={`${listboxId}-view-all`}
                role="option"
                aria-selected={highlightIndex === items.length}
                className={
                  highlightIndex === items.length
                    ? 'header-search__option header-search__option--active'
                    : 'header-search__option'
                }
              >
                <button
                  type="button"
                  className="header-search__view-all"
                  onMouseDown={(event) => event.preventDefault()}
                  onClick={goToSearchResults}
                >
                  View all results
                </button>
              </li>
            </ul>
          ) : null}
        </div>
      ) : null}
    </form>
  );
}

function SearchIcon() {
  return (
    <svg width="30" height="30" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <circle cx="11" cy="11" r="7" stroke="currentColor" strokeWidth="2" />
      <path d="M20 20l-4.5-4.5" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
    </svg>
  );
}