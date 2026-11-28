import { useState } from 'react';
import { Link } from 'react-router-dom';
import type { NavigationItem } from '../../api/types';
import { useDismissible } from '../../hooks/useDismissible';
import './main-nav.css';

interface NavLinkItemProps {
  item: NavigationItem;
  depth?: number;
  onNavigate?: () => void;
}

function isExternalItem(item: NavigationItem): boolean {
  if (item.linkKind === 'external') {
    return true;
  }
  const href = item.href ?? '';
  return /^https?:\/\//i.test(href);
}

export function NavLinkItem({ item, depth = 0, onNavigate }: NavLinkItemProps) {
  const hasChildren = (item.children?.length ?? 0) > 0;
  const target = item.href ?? '#';
  const external = isExternalItem(item);
  const showMenuIcon = depth === 0 && item.linkKind === 'category_menu';
  const [menuOpen, setMenuOpen] = useState(false);
  const { rootRef: dropdownRef, toggleSurface: toggleMenu, closeSurface: closeMenu } = useDismissible<HTMLDivElement>({
    open: menuOpen,
    onOpenChange: setMenuOpen,
    scopeId: `main-nav-${item.id}`,
  });

  const labelContent = (
    <>
      {showMenuIcon ? (
        <span className="main-nav__menu-icon" aria-hidden="true">
          <HamburgerIcon />
        </span>
      ) : null}
      <span>{item.label}</span>
    </>
  );

  const linkClass = `main-nav__link${showMenuIcon ? ' main-nav__link--with-menu-icon' : ''}`;

  const handleNavigate = () => {
    closeMenu();
    onNavigate?.();
  };

  const leafLink = external ? (
    <a
      className={linkClass}
      href={target}
      target={item.openInNewTab === false ? undefined : '_blank'}
      rel="noopener noreferrer"
      onClick={handleNavigate}
    >
      {labelContent}
    </a>
  ) : (
    <Link className={linkClass} to={target} onClick={handleNavigate}>
      {labelContent}
    </Link>
  );

  if (hasChildren) {
    return (
      <li className={`main-nav__item main-nav__item--depth-${depth}`}>
        <div ref={dropdownRef} className="main-nav__dropdown">
          <button
            type="button"
            className={`${linkClass} main-nav__link--summary`}
            aria-expanded={menuOpen}
            aria-haspopup="true"
            onClick={() => toggleMenu()}
          >
            {labelContent}
          </button>
          {menuOpen ? (
            <ul className="main-nav__sub">
              {item.children!.map((child) => (
                <NavLinkItem key={child.id} item={child} depth={depth + 1} onNavigate={onNavigate} />
              ))}
            </ul>
          ) : null}
        </div>
      </li>
    );
  }

  return <li className={`main-nav__item main-nav__item--depth-${depth}`}>{leafLink}</li>;
}

function HamburgerIcon() {
  return (
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
    </svg>
  );
}