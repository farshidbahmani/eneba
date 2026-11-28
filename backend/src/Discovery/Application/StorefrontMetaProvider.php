<?php

declare(strict_types=1);

namespace App\Discovery\Application;

use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Cms\SeoGlobal;
use Marketplace\Persistence\Entity\Cms\SeoPage;
use Marketplace\Persistence\Entity\Cms\SiteSettings;
use Marketplace\Persistence\Entity\Storefront\FooterSettings;
use Symfony\Component\Uid\Uuid;

final class StorefrontMetaProvider
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MediaPublicUrlBuilder $mediaUrls,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getMeta(): array
    {
        $settings = $this->entityManager->find(SiteSettings::class, Uuid::fromString(SiteSettings::SINGLETON_ID));
        $seo = $this->entityManager->find(SeoGlobal::class, Uuid::fromString(SeoGlobal::SINGLETON_ID));

        /** @var list<SeoPage> $pages */
        $pages = $this->entityManager->getRepository(SeoPage::class)->findBy([], ['pathPattern' => 'ASC']);

        $websiteName = $settings?->getWebsiteName() ?? 'Marketplace';
        $footerSettings = $this->entityManager->find(
            FooterSettings::class,
            Uuid::fromString(FooterSettings::SINGLETON_ID),
        );

        $logoUrl = $this->mediaUrls->url($settings?->getLogo())
            ?? $this->mediaUrls->url($footerSettings?->getLogo());

        return [
            'websiteName' => $websiteName,
            'websiteTagline' => $settings?->getWebsiteTagline(),
            'logoUrl' => $logoUrl,
            'faviconUrl' => $this->mediaUrls->url($settings?->getFavicon()),
            'defaultLocale' => $settings?->getDefaultLocale() ?? 'en',
            'supportedLocales' => $settings?->getSupportedLocales() ?? ['en'],
            'defaultCurrency' => $settings?->getDefaultCurrency() ?? 'EUR',
            'contactEmail' => $settings?->getContactEmail(),
            'socialLinks' => $settings?->getSocialLinks() ?? [],
            'copyrightText' => $settings?->getCopyrightText(),
            'seo' => [
                'defaultMetaTitle' => $seo?->getDefaultMetaTitle() ?? $websiteName,
                'defaultMetaDescription' => $seo?->getDefaultMetaDescription(),
                'defaultKeywords' => $seo?->getDefaultKeywords(),
                'ogTitle' => $seo?->getOgTitle(),
                'ogDescription' => $seo?->getOgDescription(),
                'ogImageUrl' => $this->mediaUrls->url($seo?->getOgImage()),
                'twitterCard' => $seo?->getTwitterCard(),
                'twitterTitle' => $seo?->getTwitterTitle(),
                'twitterDescription' => $seo?->getTwitterDescription(),
                'canonicalBaseUrl' => $seo?->getCanonicalBaseUrl(),
                'robotsDirective' => $seo?->getRobotsDirective(),
            ],
            'pageSeo' => array_map(static function (SeoPage $page): array {
                return [
                    'pathPattern' => $page->getPathPattern(),
                    'metaTitle' => $page->getMetaTitle(),
                    'metaDescription' => $page->getMetaDescription(),
                    'keywords' => $page->getKeywords(),
                    'robotsDirective' => $page->getRobotsDirective(),
                ];
            }, $pages),
        ];
    }
}