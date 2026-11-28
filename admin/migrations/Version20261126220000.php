<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'CMS tables: media, site settings, SEO, admin audit log (ADR-0203 Phase 2).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE cms_media_asset (id UUID NOT NULL, storage_key VARCHAR(512) NOT NULL, original_filename VARCHAR(255) NOT NULL, mime_type VARCHAR(128) NOT NULL, size_bytes INT NOT NULL, width INT DEFAULT NULL, height INT DEFAULT NULL, alt_text VARCHAR(512) DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CMS_MEDIA_STORAGE_KEY ON cms_media_asset (storage_key)');
        $this->addSql('CREATE TABLE cms_site_settings (id UUID NOT NULL, website_name VARCHAR(255) NOT NULL, website_tagline VARCHAR(512) DEFAULT NULL, default_locale VARCHAR(16) NOT NULL, supported_locales JSON NOT NULL, default_currency VARCHAR(8) NOT NULL, contact_email VARCHAR(255) DEFAULT NULL, social_links JSON NOT NULL, copyright_text VARCHAR(512) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, logo_media_id UUID DEFAULT NULL, favicon_media_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_CMS_SITE_LOGO ON cms_site_settings (logo_media_id)');
        $this->addSql('CREATE INDEX IDX_CMS_SITE_FAVICON ON cms_site_settings (favicon_media_id)');
        $this->addSql('CREATE TABLE cms_seo_global (id UUID NOT NULL, default_meta_title VARCHAR(255) DEFAULT NULL, default_meta_description VARCHAR(512) DEFAULT NULL, default_keywords VARCHAR(512) DEFAULT NULL, og_title VARCHAR(255) DEFAULT NULL, og_description VARCHAR(512) DEFAULT NULL, twitter_card VARCHAR(32) DEFAULT NULL, twitter_title VARCHAR(255) DEFAULT NULL, twitter_description VARCHAR(512) DEFAULT NULL, canonical_base_url VARCHAR(512) DEFAULT NULL, robots_directive VARCHAR(128) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, og_image_media_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_CMS_SEO_OG_IMAGE ON cms_seo_global (og_image_media_id)');
        $this->addSql('CREATE TABLE cms_seo_page (id UUID NOT NULL, path_pattern VARCHAR(255) NOT NULL, meta_title VARCHAR(255) DEFAULT NULL, meta_description VARCHAR(512) DEFAULT NULL, keywords VARCHAR(512) DEFAULT NULL, robots_directive VARCHAR(128) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_CMS_SEO_PAGE_PATH ON cms_seo_page (path_pattern)');
        $this->addSql('CREATE TABLE admin_audit_log (id UUID NOT NULL, actor_email VARCHAR(180) NOT NULL, entity_type VARCHAR(64) NOT NULL, entity_id VARCHAR(64) NOT NULL, action VARCHAR(16) NOT NULL, changes JSON DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IDX_ADMIN_AUDIT_ENTITY ON admin_audit_log (entity_type, entity_id)');
        $this->addSql('ALTER TABLE cms_site_settings ADD CONSTRAINT FK_CMS_SITE_LOGO FOREIGN KEY (logo_media_id) REFERENCES cms_media_asset (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE cms_site_settings ADD CONSTRAINT FK_CMS_SITE_FAVICON FOREIGN KEY (favicon_media_id) REFERENCES cms_media_asset (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE cms_seo_global ADD CONSTRAINT FK_CMS_SEO_OG_IMAGE FOREIGN KEY (og_image_media_id) REFERENCES cms_media_asset (id) ON DELETE SET NULL NOT DEFERRABLE');

        $this->addSql("INSERT INTO cms_site_settings (id, website_name, website_tagline, default_locale, supported_locales, default_currency, contact_email, social_links, copyright_text, updated_at) VALUES ('00000000-0000-4000-8000-000000000001', 'Marketplace', NULL, 'en', '[\"en\"]', 'EUR', NULL, '{}', NULL, NOW())");
        $this->addSql("INSERT INTO cms_seo_global (id, default_meta_title, default_meta_description, robots_directive, updated_at) VALUES ('00000000-0000-4000-8000-000000000002', 'Marketplace', 'Digital marketplace', 'index,follow', NOW())");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE cms_site_settings DROP CONSTRAINT FK_CMS_SITE_LOGO');
        $this->addSql('ALTER TABLE cms_site_settings DROP CONSTRAINT FK_CMS_SITE_FAVICON');
        $this->addSql('ALTER TABLE cms_seo_global DROP CONSTRAINT FK_CMS_SEO_OG_IMAGE');
        $this->addSql('DROP TABLE admin_audit_log');
        $this->addSql('DROP TABLE cms_seo_page');
        $this->addSql('DROP TABLE cms_seo_global');
        $this->addSql('DROP TABLE cms_site_settings');
        $this->addSql('DROP TABLE cms_media_asset');
    }
}