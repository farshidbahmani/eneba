import type { StorefrontMetaResponse, StorefrontShellResponse } from '../api/types';

/** Full site logo from meta API, then shell footer branding. */
export function resolveSiteLogoUrl(
  meta: StorefrontMetaResponse | null,
  shell: StorefrontShellResponse | null,
): string | undefined {
  return meta?.logoUrl ?? shell?.footer?.branding?.logoUrl;
}

/** Header image: site logo, or favicon as a compact mark when no logo is configured. */
export function resolveHeaderBrandImageUrl(
  meta: StorefrontMetaResponse | null,
  shell: StorefrontShellResponse | null,
): string | undefined {
  const logo = resolveSiteLogoUrl(meta, shell);
  if (logo) {
    return logo;
  }
  return meta?.faviconUrl;
}

export function isHeaderFaviconMark(
  meta: StorefrontMetaResponse | null,
  shell: StorefrontShellResponse | null,
  brandImageUrl: string | undefined,
): boolean {
  if (!brandImageUrl || !meta?.faviconUrl) {
    return false;
  }
  return brandImageUrl === meta.faviconUrl && !resolveSiteLogoUrl(meta, shell);
}

export function resolveSiteName(meta: StorefrontMetaResponse | null): string {
  return meta?.websiteName ?? 'Marketplace';
}

export function faviconMimeType(url: string): string | undefined {
  const path = url.split('?')[0]?.toLowerCase() ?? '';
  if (path.endsWith('.svg')) {
    return 'image/svg+xml';
  }
  if (path.endsWith('.png')) {
    return 'image/png';
  }
  if (path.endsWith('.ico')) {
    return 'image/x-icon';
  }
  if (path.endsWith('.webp')) {
    return 'image/webp';
  }
  if (path.endsWith('.jpg') || path.endsWith('.jpeg')) {
    return 'image/jpeg';
  }
  return undefined;
}