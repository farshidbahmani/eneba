import { useCallback, useEffect, useState } from 'react';
import { fetchHomepage } from '../api/client';
import type { HomepageResponse, HomepageSection } from '../api/types';
import { HomeContentContainer } from '../components/home/HomeContentContainer';
import { HomeSectionRenderer } from '../components/home/HomeSectionRenderer';
import { HomepageCategoryNav } from '../components/home/HomepageCategoryNav';
import { ErrorState } from '../components/ui/ErrorState';
import { EmptyState } from '../components/ui/EmptyState';
import { LoadingState } from '../components/ui/LoadingState';
import '../components/home/home.css';

function isDealsRail(section: HomepageSection): boolean {
  return section.type === 'product_rail' && section.content.collectionSlug === 'deals';
}

export function HomePage() {
  const [data, setData] = useState<HomepageResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  const load = useCallback(() => {
    setLoading(true);
    setError(null);
    fetchHomepage()
      .then((response) => {
        setData(response);
        setLoading(false);
      })
      .catch((err: unknown) => {
        setError(err instanceof Error ? err.message : 'Failed to load homepage');
        setLoading(false);
      });
  }, []);

  useEffect(() => {
    load();
  }, [load]);

  if (loading) {
    return <LoadingState label="Loading homepage" />;
  }

  if (error) {
    return <ErrorState message={error} onRetry={load} />;
  }

  if (!data || data.sections.length === 0) {
    return <EmptyState message="No homepage sections are available." />;
  }

  const bannerSection = data.sections.find((section) => section.type === 'banner');
  const otherSections = data.sections.filter((section) => section.type !== 'banner');

  return (
    <div className="home-layout">
      {bannerSection ? (
        <div className="home-layout__banner home-banner-stage">
          <HomeSectionRenderer section={bannerSection} />
        </div>
      ) : null}
      {data.categoryNavigation?.items?.length ? (
        <div className="home-category-nav-shell">
          <HomeContentContainer>
            <HomepageCategoryNav items={data.categoryNavigation.items} />
          </HomeContentContainer>
        </div>
      ) : null}
      <div className="home-layout__sections">
        {otherSections.map((section) => {
          const rendered = <HomeSectionRenderer section={section} />;
          if (isDealsRail(section)) {
            return (
              <div key={section.id} className="home-rail-deals-shell">
                <HomeContentContainer>{rendered}</HomeContentContainer>
              </div>
            );
          }
          return (
            <HomeContentContainer key={section.id}>
              {rendered}
            </HomeContentContainer>
          );
        })}
      </div>
    </div>
  );
}