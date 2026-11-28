import { describe, expect, it } from 'vitest';

import {
  buildHeaderSearchApiQuery,
  canSearchHeader,
  stepHighlightIndex,
  shouldApplySearchResponse,
  HEADER_SEARCH_MIN_QUERY_LENGTH,
} from './headerSearchAutocomplete';

describe('headerSearchAutocomplete', () => {
  it('requires at least two trimmed characters before search', () => {
    expect(HEADER_SEARCH_MIN_QUERY_LENGTH).toBe(2);
    expect(canSearchHeader('a')).toBe(false);
    expect(canSearchHeader('  a ')).toBe(false);
    expect(canSearchHeader('ab')).toBe(true);
    expect(buildHeaderSearchApiQuery('  zel ')).toBe('q=zel&limit=8');
  });

  it('wraps keyboard highlight across products and view-all', () => {
    expect(stepHighlightIndex(-1, 1, 2)).toBe(0);
    expect(stepHighlightIndex(0, -1, 2)).toBe(-1);
    expect(stepHighlightIndex(1, 1, 2)).toBe(2);
    expect(stepHighlightIndex(2, 1, 2)).toBe(-1);
    expect(stepHighlightIndex(-1, -1, 2)).toBe(2);
  });

  it('drops stale search responses', () => {
    expect(shouldApplySearchResponse(1, 2)).toBe(false);
    expect(shouldApplySearchResponse(2, 2)).toBe(true);
  });
});
