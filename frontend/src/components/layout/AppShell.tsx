import { Outlet } from 'react-router-dom';
import type { StorefrontMetaResponse, StorefrontShellResponse } from '../../api/types';
import {
  isHeaderFaviconMark,
  resolveHeaderBrandImageUrl,
  resolveSiteLogoUrl,
  resolveSiteName,
} from '../../lib/siteBranding';
import { CartToast } from '../cart/CartToast';
import { SiteFooter } from './SiteFooter';
import { SiteHeader } from './SiteHeader';
import './app-shell.css';

interface AppShellProps {
  shell: StorefrontShellResponse | null;
  meta: StorefrontMetaResponse | null;
  shellError?: string;
  onRetryShell?: () => void;
}

export function AppShell({ shell, meta, shellError, onRetryShell }: AppShellProps) {
  const headerBrandUrl = resolveHeaderBrandImageUrl(meta, shell);
  const footerLogoUrl = resolveSiteLogoUrl(meta, shell);
  const logoAlt = resolveSiteName(meta);
  const faviconMark = isHeaderFaviconMark(meta, shell, headerBrandUrl);

  return (
    <div className="app-shell">
      <SiteHeader
        navigation={shell?.navigation ?? []}
        logoUrl={headerBrandUrl}
        logoAlt={logoAlt}
        faviconMark={faviconMark}
        error={shellError}
        onRetry={onRetryShell}
      />
      <main className="app-main" id="main-content">
        <Outlet />
      </main>
      <CartToast />
      <SiteFooter
        footer={shell?.footer ?? null}
        siteCopyright={meta?.copyrightText}
        logoUrl={footerLogoUrl}
        logoAlt={logoAlt}
        localeLabel={meta?.defaultLocale}
        currency={meta?.defaultCurrency}
      />
    </div>
  );
}