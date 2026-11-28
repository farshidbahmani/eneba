import { useEffect, useMemo, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import type { HomepageBannerSlide } from '../../api/types';
import './home.css';

interface InteractiveBannerStripProps {
  slides: HomepageBannerSlide[];
}

function isExternalHref(href: string): boolean {
  return /^https?:\/\//i.test(href);
}

function slideImage(
  slide: HomepageBannerSlide,
  variant: 'collapsed' | 'expanded',
): string {
  const primary = variant === 'collapsed' ? slide.collapsedImageUrl : slide.expandedImageUrl;
  if (primary) {
    return primary;
  }
  const legacy = (slide as HomepageBannerSlide & { imageUrl?: string }).imageUrl;
  return legacy ?? '';
}

export function InteractiveBannerStrip({ slides }: InteractiveBannerStripProps) {
  const navigate = useNavigate();
  const ordered = useMemo(
    () =>
      [...slides]
        .filter(
          (slide) =>
            slideImage(slide, 'collapsed') !== '' && slideImage(slide, 'expanded') !== '',
        )
        .sort((a, b) => a.sortOrder - b.sortOrder || a.id.localeCompare(b.id)),
    [slides],
  );

  const [activeId, setActiveId] = useState(() => ordered[0]?.id ?? '');

  useEffect(() => {
    if (ordered.length === 0) {
      return;
    }
    if (!ordered.some((slide) => slide.id === activeId)) {
      setActiveId(ordered[0].id);
    }
  }, [ordered, activeId]);

  if (ordered.length === 0) {
    return null;
  }

  const handlePanelClick = (slide: HomepageBannerSlide) => {
    if (slide.id === activeId) {
      const href = slide.href;
      if (isExternalHref(href)) {
        window.open(href, '_blank', 'noopener,noreferrer');
        return;
      }
      navigate(href);
      return;
    }
    setActiveId(slide.id);
  };

  return (
    <section className="banner-strip" aria-label="Homepage promotions">
      <div className="banner-strip__track" role="list">
        {ordered.map((slide, index) => {
          const isActive = slide.id === activeId;
          return (
            <button
              key={slide.id}
              type="button"
              role="listitem"
              className={`banner-strip__panel${isActive ? ' is-active' : ''}`}
              onClick={() => handlePanelClick(slide)}
              aria-expanded={isActive}
              aria-label={
                isActive
                  ? `${slide.headline ?? `Promotion ${index + 1}`}, click again to open`
                  : `${slide.headline ?? `Promotion ${index + 1}`}, click to expand`
              }
            >
              <img
                className="banner-strip__image banner-strip__image--collapsed"
                src={slideImage(slide, 'collapsed')}
                alt=""
                decoding="async"
                aria-hidden={isActive}
              />
              <img
                className="banner-strip__image banner-strip__image--expanded"
                src={slideImage(slide, 'expanded')}
                alt=""
                decoding="async"
                aria-hidden={!isActive}
              />

            </button>
          );
        })}
      </div>
    </section>
  );
}