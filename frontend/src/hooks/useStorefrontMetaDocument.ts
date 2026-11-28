import { useEffect } from 'react';
import { useLocation } from 'react-router-dom';
import type { StorefrontMetaResponse } from '../api/types';
import { faviconMimeType } from '../lib/siteBranding';

function resolvePageSeo(meta: StorefrontMetaResponse, pathname: string) {
  const normalized = pathname === '' ? '/' : pathname;
  return meta.pageSeo.find((page) => page.pathPattern === normalized) ?? null;
}

export function useStorefrontMetaDocument(meta: StorefrontMetaResponse | null): void {
  const location = useLocation();

  useEffect(() => {
    if (!meta) {
      return;
    }

    const page = resolvePageSeo(meta, location.pathname);
    const title = page?.metaTitle ?? meta.seo.defaultMetaTitle ?? meta.websiteName;
    document.title = title;

    const setMeta = (name: string, content: string | undefined | null) => {
      if (!content) {
        return;
      }
      let tag = document.head.querySelector(`meta[name="${name}"]`);
      if (!tag) {
        tag = document.createElement('meta');
        tag.setAttribute('name', name);
        document.head.appendChild(tag);
      }
      tag.setAttribute('content', content);
    };

    setMeta('description', page?.metaDescription ?? meta.seo.defaultMetaDescription);
    setMeta('keywords', page?.keywords ?? meta.seo.defaultKeywords);
    setMeta('robots', page?.robotsDirective ?? meta.seo.robotsDirective);

    const applyFavicon = (rel: string, href: string) => {
      let link = document.head.querySelector<HTMLLinkElement>(`link[rel="${rel}"]`);
      if (!link) {
        link = document.createElement('link');
        link.rel = rel;
        document.head.appendChild(link);
      }
      link.href = href;
      const mime = faviconMimeType(href);
      if (mime) {
        link.type = mime;
      } else {
        link.removeAttribute('type');
      }
    };

    if (meta.faviconUrl) {
      applyFavicon('icon', meta.faviconUrl);
      applyFavicon('shortcut icon', meta.faviconUrl);
    }
  }, [meta, location.pathname]);
}