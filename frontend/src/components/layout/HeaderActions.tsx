import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../../auth/AuthContext';
import { useCart } from '../../cart/CartContext';
import { useDismissible } from '../../hooks/useDismissible';

export function HeaderActions() {
  const { buyer, loading: authLoading, logout } = useAuth();
  const { itemCount } = useCart();
  const [menuOpen, setMenuOpen] = useState(false);
  const { rootRef: accountRef, toggleSurface: toggleAccountMenu, closeSurface: closeAccountMenu } = useDismissible<HTMLDivElement>({
    open: menuOpen,
    onOpenChange: setMenuOpen,
    scopeId: 'header-account-menu',
  });

  const shortEmail = buyer?.email ? buyer.email.split('@')[0] : '';

  return (
    <div className="header-actions">
      <Link className="header-actions__icon" to="/wishlist" aria-label="Wishlist">
        <HeartIcon />
      </Link>
      <Link
        className="header-actions__icon header-actions__cart"
        to="/cart"
        aria-label={itemCount > 0 ? `Cart, ${itemCount} items` : 'Cart'}
      >
        <CartIcon />
        {itemCount > 0 ? (
          <span className="header-actions__badge" aria-hidden="true">
            {itemCount > 9 ? '9+' : itemCount}
          </span>
        ) : null}
      </Link>
      {authLoading ? (
        <span className="header-actions__auth header-actions__auth--loading" aria-hidden="true">
          <UserIcon />
          <span className="header-actions__auth-text">…</span>
        </span>
      ) : buyer ? (
        <div ref={accountRef} className="header-actions__account">
          <button
            type="button"
            className="header-actions__auth"
            aria-expanded={menuOpen}
            aria-haspopup="true"
            onClick={() => toggleAccountMenu()}
          >
            <UserIcon />
            <span className="header-actions__auth-text">{shortEmail}</span>
          </button>
          {menuOpen ? (
            <div className="header-actions__menu" role="menu">
              <p className="header-actions__menu-email">{buyer.email}</p>
              <Link role="menuitem" to="/orders" onClick={() => closeAccountMenu()}>
                Your orders
              </Link>
              <Link role="menuitem" to="/cart" onClick={() => closeAccountMenu()}>
                Cart{itemCount > 0 ? ` (${itemCount})` : ''}
              </Link>
              <button
                type="button"
                role="menuitem"
                className="header-actions__menu-logout"
                onClick={() => {
                  closeAccountMenu();
                  void logout();
                }}
              >
                Sign out
              </button>
            </div>
          ) : null}
        </div>
      ) : (
        <Link className="header-actions__auth" to="/login">
          <UserIcon />
          <span className="header-actions__auth-text">Log in | Register</span>
        </Link>
      )}
    </div>
  );
}

function HeartIcon() {
  return (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <path
        d="M12 20.5l-1.1-1C5.5 14.9 2 11.7 2 8a4.5 4.5 0 018-2.7A4.5 4.5 0 0112 6.3 4.5 4.5 0 0120 5.3 4.5 4.5 0 0122 8c0 3.7-3.5 6.9-8.9 11.5L12 20.5z"
        stroke="currentColor"
        strokeWidth="1.75"
      />
    </svg>
  );
}

function CartIcon() {
  return (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <path
        d="M6 6h15l-1.5 9H7.5L6 6z"
        stroke="currentColor"
        strokeWidth="1.75"
        strokeLinejoin="round"
      />
      <path d="M6 6L5 3H2" stroke="currentColor" strokeWidth="1.75" strokeLinecap="round" />
      <circle cx="9.5" cy="19" r="1.25" fill="currentColor" />
      <circle cx="17.5" cy="19" r="1.25" fill="currentColor" />
    </svg>
  );
}

function UserIcon() {
  return (
    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      <circle cx="12" cy="8" r="4" stroke="currentColor" strokeWidth="1.75" />
      <path
        d="M5 20c1.5-3.5 4.2-5.5 7-5.5s5.5 2 7 5.5"
        stroke="currentColor"
        strokeWidth="1.75"
        strokeLinecap="round"
      />
    </svg>
  );
}