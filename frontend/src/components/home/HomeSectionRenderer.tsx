import type { HomepageSection } from '../../api/types';
import { InteractiveBannerStrip } from './InteractiveBannerStrip';
import { CategoryShortcuts } from './CategoryShortcuts';
import { ProductRail } from './ProductRail';

interface HomeSectionRendererProps {
  section: HomepageSection;
}

export function HomeSectionRenderer({ section }: HomeSectionRendererProps) {
  switch (section.type) {
    case 'banner':
      return <InteractiveBannerStrip slides={section.content.banners} />;
    case 'product_rail':
      return (
        <ProductRail
          title={section.title}
          collectionSlug={section.content.collectionSlug}
          items={section.content.items}
        />
      );
    case 'category_shortcuts':
      return <CategoryShortcuts title={section.title} items={section.content.items} />;
    default:
      return null;
  }
}