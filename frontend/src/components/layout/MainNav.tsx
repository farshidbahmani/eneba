import type { NavigationItem } from '../../api/types';
import { NavLinkItem } from './NavLinkItem';
import './main-nav.css';

interface MainNavProps {
  items: NavigationItem[];
  mobileOpen: boolean;
  onNavigate?: () => void;
}

export function MainNav({ items, mobileOpen, onNavigate }: MainNavProps) {
  if (items.length === 0) {
    return null;
  }

  return (
    <nav
      id="primary-navigation"
      className={`main-nav ${mobileOpen ? 'main-nav--open' : ''}`}
      aria-label="Primary"
    >
      <ul className="main-nav__list">
        {items.map((item) => (
          <NavLinkItem key={item.id} item={item} onNavigate={onNavigate} />
        ))}
      </ul>
    </nav>
  );
}