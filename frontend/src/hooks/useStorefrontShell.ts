import { useCallback, useEffect, useRef, useState } from 'react';
import { fetchStorefrontShell, fetchStorefrontShellRevision } from '../api/client';
import type { StorefrontShellResponse } from '../api/types';

const REVISION_POLL_MS = 10_000;

/**
 * Loads storefront shell once, then polls revision so admin navigation changes appear without a full page reload.
 */
export function useStorefrontShell(): {
  shell: StorefrontShellResponse | null;
  shellError: string | undefined;
  retryShell: () => void;
} {
  const [shell, setShell] = useState<StorefrontShellResponse | null>(null);
  const [shellError, setShellError] = useState<string | undefined>();
  const revisionRef = useRef<number | null>(null);

  const applyShell = useCallback((data: StorefrontShellResponse) => {
    revisionRef.current = data.revision ?? revisionRef.current;
    setShell(data);
    setShellError(undefined);
  }, []);

  const loadShell = useCallback(() => {
    setShellError(undefined);
    fetchStorefrontShell()
      .then((response) => applyShell(response))
      .catch((err: unknown) => {
        setShell(null);
        setShellError(err instanceof Error ? err.message : 'Failed to load storefront shell');
      });
  }, [applyShell]);

  const syncIfStale = useCallback(() => {
    fetchStorefrontShellRevision()
      .then(({ revision }) => {
        if (revisionRef.current !== null && revision !== revisionRef.current) {
          return fetchStorefrontShell().then(applyShell);
        }
        if (revisionRef.current === null) {
          revisionRef.current = revision;
        }
        return undefined;
      })
      .catch(() => undefined);
  }, [applyShell]);

  useEffect(() => {
    loadShell();
  }, [loadShell]);

  useEffect(() => {
    const interval = window.setInterval(() => {
      void syncIfStale();
    }, REVISION_POLL_MS);

    const onFocus = () => {
      void syncIfStale();
    };
    const onVisible = () => {
      if (document.visibilityState === 'visible') {
        void syncIfStale();
      }
    };

    window.addEventListener('focus', onFocus);
    document.addEventListener('visibilitychange', onVisible);

    return () => {
      window.clearInterval(interval);
      window.removeEventListener('focus', onFocus);
      document.removeEventListener('visibilitychange', onVisible);
    };
  }, [syncIfStale]);

  return { shell, shellError, retryShell: loadShell };
}