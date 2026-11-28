import { useState } from 'react';
import { Link } from 'react-router-dom';
import type { NavigationItem } from '../../api/types';
import { DismissibleScopeProvider } from '../../hooks/DismissibleScope';
import { useDismissible } from '../../hooks/useDismissible';
import { HeaderActions } from './HeaderActions';
import { HeaderLocale } from './HeaderLocale';
import { HeaderSearch } from './HeaderSearch';
import { MainNav } from './MainNav';
import './site-header.css';

interface SiteHeaderProps {
  navigation: NavigationItem[];
  logoUrl?: string;
  logoAlt: string;
  faviconMark?: boolean;
  error?: string;
  onRetry?: () => void;
}

export function SiteHeader(props: SiteHeaderProps) {
  return (
    <DismissibleScopeProvider>
      <SiteHeaderBody {...props} />
    </DismissibleScopeProvider>
  );
}

function SiteHeaderBody({
  navigation,
  logoUrl,
  logoAlt,
  faviconMark = false,
  error,
  onRetry,
}: SiteHeaderProps) {
  const [mobileOpen, setMobileOpen] = useState(false);
  const { rootRef: headerRef, toggleSurface: toggleMobileNav } = useDismissible({
    open: mobileOpen,
    onOpenChange: setMobileOpen,
    scopeId: 'site-header-mobile-nav',
  });

  return (
    <header ref={headerRef} className="site-header">
      <div className="site-header__top">
        <div className="site-header__top-inner">
          <Link className="site-header__brand" to="/" onClick={() => setMobileOpen(false)}>
            {logoUrl ? (
              <img
                className={
                  faviconMark ? 'site-header__logo site-header__logo--favicon' : 'site-header__logo'
                }
                src={logoUrl}
                alt={logoAlt}
                width={faviconMark ? 32 : 120}
                height={faviconMark ? 32 : 32}
              />
            ) : (
              <span className="site-header__logo site-header__logo-text" title={logoAlt}>
                {logoAlt}
              </span>
            )}
          </Link>
          <HeaderSearch />
          <HeaderLocale />
          <div className="site-header__utilities-end">
            <HeaderActions />
            <button
              type="button"
              className="site-header__menu-toggle"
              aria-expanded={mobileOpen}
              aria-controls="primary-navigation"
              onClick={() => toggleMobileNav()}
            >
              Menu
            </button>
          </div>
          {error ? (
            <div className="site-header__banner-error">
              <span>Navigation unavailable</span>
              {onRetry ? (
                <button type="button" className="state__button" onClick={onRetry}>
                  Retry
                </button>
              ) : null}
            </div>
          ) : null}
        </div>
      </div>
      <div className="site-header__nav-row">
        <div className="site-header__nav-inner">
          <MainNav
            items={navigation}
            mobileOpen={mobileOpen}
            onNavigate={() => setMobileOpen(false)}
          />
        </div>
      </div>
    </header>
  );
}