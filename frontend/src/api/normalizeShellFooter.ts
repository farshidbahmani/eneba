import type {
  FooterColumn,
  FooterLink,
  FooterLinkKind,
  StorefrontFooter,
  StorefrontShellResponse,
} from './types';

function normalizeFooterLink(raw: unknown, index: number): FooterLink | null {
  if (!raw || typeof raw !== 'object') {
    return null;
  }
  const link = raw as Record<string, unknown>;
  const label = typeof link.label === 'string' ? link.label : '';
  if (label === '') {
    return null;
  }
  const href = typeof link.href === 'string' ? link.href : undefined;
  let linkKind = typeof link.linkKind === 'string' ? (link.linkKind as FooterLinkKind) : undefined;
  if (!linkKind) {
    linkKind = href?.match(/^https?:\/\//i) ? 'external' : 'spa_route';
  }
  const childrenRaw = link.children;
  const children = Array.isArray(childrenRaw)
    ? childrenRaw
        .map((child, childIndex) => normalizeFooterLink(child, childIndex))
        .filter((child): child is FooterLink => child !== null)
    : undefined;

  return {
    id: typeof link.id === 'string' ? link.id : `legacy-link-${index}-${label}`,
    label,
    sortOrder: typeof link.sortOrder === 'number' ? link.sortOrder : index,
    linkKind,
    href,
    openInNewTab: link.openInNewTab === true || linkKind === 'external',
    children: children && children.length > 0 ? children : undefined,
  };
}

function normalizeFooterColumn(raw: unknown, index: number): FooterColumn | null {
  if (!raw || typeof raw !== 'object') {
    return null;
  }
  const column = raw as Record<string, unknown>;
  const linksRaw = column.links;
  const links = Array.isArray(linksRaw)
    ? linksRaw
        .map((link, linkIndex) => normalizeFooterLink(link, linkIndex))
        .filter((link): link is FooterLink => link !== null)
    : [];

  return {
    id: typeof column.id === 'string' ? column.id : `legacy-column-${index}`,
    title: typeof column.title === 'string' ? column.title : undefined,
    sortOrder: typeof column.sortOrder === 'number' ? column.sortOrder : index,
    links,
  };
}

/** Accepts legacy shell payloads where `footer` was a column array. */
export function normalizeShellFooter(raw: unknown): StorefrontFooter {
  if (raw === null || raw === undefined) {
    return { columns: [] };
  }

  if (Array.isArray(raw)) {
    const columns = raw
      .map((column, index) => normalizeFooterColumn(column, index))
      .filter((column): column is FooterColumn => column !== null);
    return { columns };
  }

  if (typeof raw === 'object') {
    const footer = raw as Record<string, unknown>;
    const columnsRaw = footer.columns ?? footer.items;
    const columns = Array.isArray(columnsRaw)
      ? columnsRaw
          .map((column, index) => normalizeFooterColumn(column, index))
          .filter((column): column is FooterColumn => column !== null)
      : [];

    const branding =
      footer.branding && typeof footer.branding === 'object'
        ? (footer.branding as StorefrontFooter['branding'])
        : undefined;

    const socialRaw = footer.socialLinks;
    const socialLinks = Array.isArray(socialRaw)
      ? (socialRaw as StorefrontFooter['socialLinks'])
      : undefined;

    return { columns, branding, socialLinks };
  }

  return { columns: [] };
}

export function normalizeStorefrontShell(payload: StorefrontShellResponse): StorefrontShellResponse {
  return {
    ...payload,
    footer: normalizeShellFooter(payload.footer),
  };
}