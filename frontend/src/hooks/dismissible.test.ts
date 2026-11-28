import { describe, expect, it } from 'vitest';

import { isPointerDownOutside, shouldCloseOnEscapeKey } from './dismissible';

describe('dismissible', () => {
  it('detects outside pointer targets', () => {
    const root = document.createElement('div');
    const inner = document.createElement('button');
    root.appendChild(inner);
    document.body.appendChild(root);

    expect(isPointerDownOutside(root, inner)).toBe(false);
    expect(isPointerDownOutside(root, document.body)).toBe(true);

    root.remove();
  });

  it('closes on Escape', () => {
    expect(shouldCloseOnEscapeKey('Escape')).toBe(true);
    expect(shouldCloseOnEscapeKey('Enter')).toBe(false);
  });
});