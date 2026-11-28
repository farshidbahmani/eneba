import { createContext, useCallback, useContext, useMemo, useRef, type ReactNode } from 'react';

interface DismissibleScopeValue {
  requestOpen: (id: string, close: () => void) => void;
  release: (id: string) => void;
}

const DismissibleScopeContext = createContext<DismissibleScopeValue | null>(null);

export function DismissibleScopeProvider({ children }: { children: ReactNode }) {
  const entries = useRef(new Map<string, () => void>());

  const requestOpen = useCallback((id: string, close: () => void) => {
    entries.current.forEach((closeOther, key) => {
      if (key !== id) {
        closeOther();
      }
    });
    entries.current.set(id, close);
  }, []);

  const release = useCallback((id: string) => {
    entries.current.delete(id);
  }, []);

  const value = useMemo(
    () => ({
      requestOpen,
      release,
    }),
    [release, requestOpen],
  );

  return <DismissibleScopeContext.Provider value={value}>{children}</DismissibleScopeContext.Provider>;
}

export function useDismissibleScope() {
  return useContext(DismissibleScopeContext);
}