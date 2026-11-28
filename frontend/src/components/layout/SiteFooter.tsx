import { type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import type { FooterColumn, FooterLink, FooterSocialLink, StorefrontFooter } from '../../api/types';

interface SiteFooterProps {
  footer: StorefrontFooter | null;
  siteCopyright?: string;
  logoUrl?: string;
  logoAlt?: string;
  localeLabel?: string;
  currency?: string;
}

const ASIDE_TITLES = new Set(['Payments', 'Reviews', 'Partners']);

function FooterLinkItem({ link }: { link: FooterLink }) {
  const isExternal = link.linkKind === 'external' || link.openInNewTab;
  const children = link.children ?? [];

  if (link.linkKind === 'link_group' && children.length > 0) {
    return (
      <li className="site-footer__group">
        <span className="site-footer__group-label">{link.label}</span>
        <ul className="site-footer__links site-footer__links--nested">
          {children.map((child) => (
            <FooterLinkItem key={child.id} link={child} />
          ))}
        </ul>
      </li>
    );
  }

  if (!link.href) {
    return (
      <li>
        <span className="site-footer__link">{link.label}</span>
      </li>
    );
  }

  if (isExternal) {
    return (
      <li>
        <a className="site-footer__link" href={link.href} target="_blank" rel="noopener noreferrer">
          {link.label}
        </a>
      </li>
    );
  }

  return (
    <li>
      <Link className="site-footer__link" to={link.href}>
        {link.label}
      </Link>
    </li>
  );
}

function ColumnBlock({ column }: { column: FooterColumn }) {
  const links = [...(column.links ?? [])].sort((a, b) => a.sortOrder - b.sortOrder);
  return (
    <div className="site-footer__column">
      {column.title ? <h2 className="site-footer__title">{column.title}</h2> : null}
      <ul className="site-footer__links">
        {links.map((link) => (
          <FooterLinkItem key={link.id} link={link} />
        ))}
      </ul>
    </div>
  );
}

function socialMark(label: string): string {
  const key = label.trim().toLowerCase();
  if (key === 'facebook') return 'f';
  if (key === 'x' || key === 'twitter') return '𝕏';
  if (key === 'instagram') return '◎';
  if (key === 'youtube') return '▶';
  if (key === 'discord') return '⌘';
  if (key === 'twitch') return '◉';
  return label.slice(0, 1).toUpperCase();
}

export function SiteFooter({
  footer,
  siteCopyright,
  logoUrl,
  logoAlt = 'Marketplace',
  localeLabel,
  currency,
}: SiteFooterProps) {
  const columns = [...(footer?.columns ?? [])].sort((a, b) => a.sortOrder - b.sortOrder);
  const payments = columns.find((column) => column.title === 'Payments');
  const reviews = columns.find((column) => column.title === 'Reviews');
  const partners = columns.find((column) => column.title === 'Partners');
  const mainColumns = columns.filter((column) => !ASIDE_TITLES.has(column.title ?? ''));
  const social = [...(footer?.socialLinks ?? [])].sort((a, b) => a.sortOrder - b.sortOrder);
  const copyright = footer?.branding?.copyrightText ?? siteCopyright;
  const brandLogo = footer?.branding?.logoUrl ?? logoUrl;
  const regionLabel = [localeLabel, currency].filter(Boolean).join(' | ');

  if (columns.length === 0 && social.length === 0 && !copyright) {
    return null;
  }

  const onSubscribe = (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
  };

  return (
    <footer className="site-footer">
      <div className="site-footer__wrap">
        <div className="site-footer__top">
          {brandLogo ? <img className="site-footer__logo" src={brandLogo} alt={logoAlt} /> : <span className="site-footer__logo-text">{logoAlt}</span>}
          {payments ? (
            <ul className="site-footer__payments">
              {payments.links.map((link) => (
                <li key={link.id} className="site-footer__pay">
                  {link.label}
                </li>
              ))}
            </ul>
          ) : null}
        </div>

        <div className="site-footer__grid">
          {mainColumns.map((column) => (
            <ColumnBlock key={column.id} column={column} />
          ))}
          <div className="site-footer__aside">
            {social.length > 0 ? (
              <div>
                <h2 className="site-footer__title">Follow us</h2>
                <ul className="site-footer__social">
                  {social.map((item) => (
                    <SocialItem key={item.id} item={item} />
                  ))}
                </ul>
              </div>
            ) : null}
            {reviews ? (
              <div className="site-footer__reviews">
                <h2 className="site-footer__title">See our reviews on</h2>
                <ul className="site-footer__links">
                  {reviews.links.map((link) => (
                    <li key={link.id}>
                      <a className="site-footer__review-card" href={link.href} target="_blank" rel="noopener noreferrer">
                        <span className="site-footer__stars" aria-hidden="true">★★★★★</span>
                        <span>{link.label}</span>
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            ) : null}
            {partners ? (
              <ul className="site-footer__partners">
                {partners.links.map((link) =>
                  link.linkKind === 'external' || link.openInNewTab ? (
                    <li key={link.id}>
                      <a className="site-footer__partner" href={link.href} target="_blank" rel="noopener noreferrer">
                        {link.label}
                      </a>
                    </li>
                  ) : (
                    <li key={link.id}>
                      <Link className="site-footer__partner" to={link.href ?? '/'}>
                        {link.label}
                      </Link>
                    </li>
                  ),
                )}
              </ul>
            ) : null}
          </div>
        </div>

        <div className="site-footer__lower">
          <form className="site-footer__newsletter" onSubmit={onSubscribe}>
            <h2 className="site-footer__title">Get personalized game deals</h2>
            <div className="site-footer__newsletter-row">
              <label className="site-footer__sr" htmlFor="footer-email">
                Email
              </label>
              <input id="footer-email" className="site-footer__email" type="email" name="email" placeholder="Enter your email" required />
              <button className="site-footer__subscribe" type="submit">
                Subscribe
              </button>
            </div>
            <p className="site-footer__note">You can unsubscribe at any time.</p>
          </form>
          {regionLabel ? <p className="site-footer__locale">{regionLabel}</p> : null}
        </div>

        {copyright ? <p className="site-footer__copyright">{copyright}</p> : null}
      </div>
    </footer>
  );
}

function SocialItem({ item }: { item: FooterSocialLink }) {
  return (
    <li>
      <a className="site-footer__social-link" href={item.href} target="_blank" rel="noopener noreferrer" aria-label={item.label}>
        {item.iconUrl ? <img src={item.iconUrl} alt="" width={18} height={18} /> : socialMark(item.label)}
      </a>
    </li>
  );
}
