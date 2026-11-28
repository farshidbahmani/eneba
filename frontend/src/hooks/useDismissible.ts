import { useEffect, useId, useRef } from 'react';

import { isPointerDownOutside, shouldCloseOnEscapeKey } from './dismissible';
import { useDismissibleScope } from './DismissibleScope';

interface UseDismissibleOptions {
  open: boolean;
  onOpenChange: (open: boolean) => void;
  closeOnEscape?: boolean;
  /** When set, opening this surface closes other surfaces in the same scope. */
  scopeId?: string;
}

export function useDismissible<T extends HTMLElement = HTMLElement>({
  open,
  onOpenChange,
  closeOnEscape = true,
  scopeId,
}: UseDismissibleOptions) {
  const rootRef = useRef<T | null>(null);
  const autoId = useId();
  const effectiveScopeId = scopeId ?? autoId;
  const scope = useDismissibleScope();

  const openSurface = () => {
    if (scope) {
      scope.requestOpen(effectiveScopeId, () => onOpenChange(false));
    }
    onOpenChange(true);
  };

  const closeSurface = () => {
    onOpenChange(false);
    scope?.release(effectiveScopeId);
  };

  const toggleSurface = () => {
    if (open) {
      closeSurface();
    } else {
      openSurface();
    }
  };

  useEffect(() => {
    if (!open) {
      scope?.release(effectiveScopeId);
      return;
    }

    if (scope) {
      scope.requestOpen(effectiveScopeId, () => onOpenChange(false));
    }

    const onPointerDown = (event: PointerEvent) => {
      if (!isPointerDownOutside(rootRef.current, event.target)) {
        return;
      }
      closeSurface();
    };

    const onKeyDown = (event: KeyboardEvent) => {
      if (closeOnEscape && shouldCloseOnEscapeKey(event.key)) {
        event.preventDefault();
        closeSurface();
      }
    };

    document.addEventListener('pointerdown', onPointerDown, true);
    document.addEventListener('keydown', onKeyDown);

    return () => {
      document.removeEventListener('pointerdown', onPointerDown, true);
      document.removeEventListener('keydown', onKeyDown);
      scope?.release(effectiveScopeId);
    };
  }, [closeOnEscape, effectiveScopeId, onOpenChange, open, scope]);

  return {
    rootRef,
    openSurface,
    closeSurface,
    toggleSurface,
  };
}