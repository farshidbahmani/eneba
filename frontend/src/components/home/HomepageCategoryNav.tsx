import { useCallback, useEffect, useRef, useState } from 'react';
import { Link } from 'react-router-dom';
import type { HomepageCategoryNavItem } from '../../api/types';

interface HomepageCategoryNavProps {
  items: HomepageCategoryNavItem[];
}

function isExternalItem(item: HomepageCategoryNavItem): boolean {
  if (item.linkKind === 'external') {
    return true;
  }
  return /^https?:\/\//i.test(item.href);
}

export function HomepageCategoryNav({ items }: HomepageCategoryNavProps) {
  const trackRef = useRef<HTMLUListElement>(null);
  const [canScrollLeft, setCanScrollLeft] = useState(false);
  const [canScrollRight, setCanScrollRight] = useState(false);

  const updateArrows = useCallback(() => {
    const el = trackRef.current;
    if (!el) {
      return;
    }
    const maxScroll = el.scrollWidth - el.clientWidth;
    setCanScrollLeft(el.scrollLeft > 4);
    setCanScrollRight(maxScroll > 4 && el.scrollLeft < maxScroll - 4);
  }, []);

  useEffect(() => {
    updateArrows();
    const el = trackRef.current;
    if (!el) {
      return undefined;
    }
    const onScroll = () => updateArrows();
    el.addEventListener('scroll', onScroll, { passive: true });
    const ro = new ResizeObserver(() => updateArrows());
    ro.observe(el);
    return () => {
      el.removeEventListener('scroll', onScroll);
      ro.disconnect();
    };
  }, [items, updateArrows]);

  const scrollByStep = (direction: -1 | 1) => {
    const el = trackRef.current;
    if (!el) {
      return;
    }
    const step = Math.max(el.clientWidth * 0.65, 200);
    el.scrollBy({ left: direction * step, behavior: 'smooth' });
  };

  if (items.length === 0) {
    return null;
  }

  return (
    <nav className="home-category-nav" aria-label="Category shortcuts">
      {canScrollLeft ? (
        <button
          type="button"
          className="home-category-nav__arrow home-category-nav__arrow--prev"
          aria-label="Scroll categories left"
          onClick={() => scrollByStep(-1)}
        >
          <ChevronIcon direction="left" />
        </button>
      ) : null}
      <ul ref={trackRef} className="home-category-nav__track">
        {items.map((item) => (
          <li key={item.id} className="home-category-nav__item">
            <CategoryNavLink item={item} />
          </li>
        ))}
      </ul>
      {canScrollRight ? (
        <button
          type="button"
          className="home-category-nav__arrow home-category-nav__arrow--next"
          aria-label="Scroll categories right"
          onClick={() => scrollByStep(1)}
        >
          <ChevronIcon direction="right" />
        </button>
      ) : null}
    </nav>
  );
}

function CategoryNavIcon({ icon }: { icon: HomepageCategoryNavItem['icon'] }) {
  if (icon.type === 'svg') {
    return (
      <span
        className="home-category-nav__icon home-category-nav__icon--svg"
        aria-hidden="true"
        dangerouslySetInnerHTML={{ __html: icon.svgMarkup }}
      />
    );
  }

  return (
    <img
      className="home-category-nav__icon"
      src={icon.imageUrl}
      alt=""
      width={48}
      height={48}
      loading="lazy"
      decoding="async"
    />
  );
}

function CategoryNavLink({ item }: { item: HomepageCategoryNavItem }) {
  const external = isExternalItem(item);
  const content = (
    <>
      <CategoryNavIcon icon={item.icon} />
      <span className="home-category-nav__label">{item.label}</span>
    </>
  );

  if (external) {
    return (
      <a
        className="home-category-nav__link"
        href={item.href}
        target={item.openInNewTab === false ? undefined : '_blank'}
        rel="noopener noreferrer"
      >
        {content}
      </a>
    );
  }

  return (
    <Link className="home-category-nav__link" to={item.href}>
      {content}
    </Link>
  );
}

function ChevronIcon({ direction }: { direction: 'left' | 'right' }) {
  return (
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
      {direction === 'left' ? (
        <path d="M15 6l-6 6 6 6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
      ) : (
        <path d="M9 6l6 6-6 6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
      )}
    </svg>
  );
}