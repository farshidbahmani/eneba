export type NavigationLinkKind = 'spa_route' | 'category_menu' | 'listing_filter' | 'external';

export interface NavigationItem {
  id: string;
  label: string;
  sortOrder: number;
  linkKind: NavigationLinkKind;
  href?: string;
  openInNewTab?: boolean;
  children?: NavigationItem[];
}

export type FooterLinkKind = 'spa_route' | 'listing_filter' | 'link_group' | 'external';

export interface FooterLink {
  id: string;
  label: string;
  sortOrder: number;
  linkKind: FooterLinkKind;
  href?: string;
  openInNewTab?: boolean;
  children?: FooterLink[];
}

export interface FooterColumn {
  id: string;
  title?: string;
  sortOrder: number;
  links: FooterLink[];
}

export interface FooterBranding {
  logoUrl?: string;
  copyrightText?: string;
}

export interface FooterSocialLink {
  id: string;
  label: string;
  href: string;
  sortOrder: number;
  iconUrl?: string;
  openInNewTab?: boolean;
}

export interface StorefrontFooter {
  columns: FooterColumn[];
  branding?: FooterBranding;
  socialLinks?: FooterSocialLink[];
}

export interface StorefrontShellResponse {
  /** Bumped when admin changes navigation/footer; used for live sync without full reload. */
  revision?: number;
  navigation: NavigationItem[];
  footer: StorefrontFooter;
}

export interface StorefrontSeoMeta {
  defaultMetaTitle: string;
  defaultMetaDescription?: string;
  defaultKeywords?: string;
  ogTitle?: string;
  ogDescription?: string;
  ogImageUrl?: string;
  twitterCard?: string;
  twitterTitle?: string;
  twitterDescription?: string;
  canonicalBaseUrl?: string;
  robotsDirective?: string;
}

export interface StorefrontPageSeo {
  pathPattern: string;
  metaTitle?: string;
  metaDescription?: string;
  keywords?: string;
  robotsDirective?: string;
}

export interface StorefrontMetaResponse {
  websiteName: string;
  websiteTagline?: string;
  logoUrl?: string;
  faviconUrl?: string;
  defaultLocale: string;
  supportedLocales: string[];
  defaultCurrency: string;
  contactEmail?: string;
  socialLinks: Record<string, string>;
  copyrightText?: string;
  seo: StorefrontSeoMeta;
  pageSeo: StorefrontPageSeo[];
}

export type HomepageSectionType = 'banner' | 'product_rail' | 'category_shortcuts';

export interface ProductCard {
  productId: string;
  title: string;
  thumbnailUrl: string;
  listingPriceCents: number;
  platform: string;
  region: string;
  isDeal: boolean;
  referencePriceCents?: number;
}

export type ProductListSort = 'price_asc' | 'price_desc' | 'name_asc';

export interface ProductCardListResponse {
  items: ProductCard[];
  total: number;
  limit: number;
  offset: number;
}

export interface ProductOffer {
  offerId: string;
  sellerName: string;
  priceCents: number;
  availability: 'in_stock' | 'out_of_stock' | 'inactive';
}

export interface ProductDetail {
  productId: string;
  title: string;
  platform: string;
  region: string;
  genre: string;
  description: string;
  thumbnailUrl: string;
  fullCoverUrl: string;
  releaseDate: string;
  publisher: string;
  developer?: string;
}

export interface ProductDetailResponse {
  product: ProductDetail;
  offers: ProductOffer[];
}

export interface HomepageBannerSlide {
  id: string;
  sortOrder: number;
  collapsedImageUrl: string;
  expandedImageUrl: string;
  href: string;
  headline?: string;
  subheadline?: string;
  ctaLabel?: string;
}

export interface CategoryShortcut {
  genre: string;
  label: string;
}

export type HomepageSection =
  | {
      id: string;
      type: 'banner';
      title: string | null;
      sortOrder: number;
      content: { banners: HomepageBannerSlide[] };
    }
  | {
      id: string;
      type: 'product_rail';
      title: string | null;
      sortOrder: number;
      content: { collectionSlug: string; items: ProductCard[] };
    }
  | {
      id: string;
      type: 'category_shortcuts';
      title: string | null;
      sortOrder: number;
      content: { items: CategoryShortcut[] };
    };

export type HomepageCategoryNavIcon =
  | { type: 'image'; imageUrl: string }
  | { type: 'svg'; svgMarkup: string };

export interface HomepageCategoryNavItem {
  id: string;
  label: string;
  icon: HomepageCategoryNavIcon;
  href: string;
  linkKind: NavigationLinkKind;
  sortOrder: number;
  openInNewTab?: boolean;
}

export interface HomepageResponse {
  sections: HomepageSection[];
  categoryNavigation?: {
    items: HomepageCategoryNavItem[];
  };
}