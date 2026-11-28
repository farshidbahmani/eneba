<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128103000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Footer visibility, link kinds, nesting, branding settings, and social links.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE storefront_footer_column ADD COLUMN IF NOT EXISTS visible BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE storefront_footer_link ADD COLUMN IF NOT EXISTS visible BOOLEAN DEFAULT true NOT NULL');
        $this->addSql('ALTER TABLE storefront_footer_link ADD COLUMN IF NOT EXISTS link_kind VARCHAR(32) DEFAULT \'spa_route\' NOT NULL');
        $this->addSql('ALTER TABLE storefront_footer_link ALTER COLUMN href DROP NOT NULL');
        $this->addSql('ALTER TABLE storefront_footer_link ADD COLUMN IF NOT EXISTS parent_id UUID DEFAULT NULL');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_FOOTER_LINK_PARENT ON storefront_footer_link (parent_id)');
        $this->addSql('DO $$ BEGIN ALTER TABLE storefront_footer_link ADD CONSTRAINT FK_FOOTER_LINK_PARENT FOREIGN KEY (parent_id) REFERENCES storefront_footer_link (id) ON DELETE CASCADE NOT DEFERRABLE; EXCEPTION WHEN duplicate_object THEN NULL; END $$;');

        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_footer_settings (
            id UUID NOT NULL,
            copyright_text VARCHAR(512) DEFAULT NULL,
            logo_media_id UUID DEFAULT NULL,
            PRIMARY KEY (id)
        )');
        $this->addSql('DO $$ BEGIN ALTER TABLE storefront_footer_settings ADD CONSTRAINT FK_FOOTER_SETTINGS_LOGO FOREIGN KEY (logo_media_id) REFERENCES cms_media_asset (id) ON DELETE SET NULL NOT DEFERRABLE; EXCEPTION WHEN duplicate_object THEN NULL; END $$;');

        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_footer_social_link (
            id UUID NOT NULL,
            label VARCHAR(255) NOT NULL,
            href VARCHAR(512) NOT NULL,
            sort_order INT NOT NULL,
            visible BOOLEAN NOT NULL,
            icon_media_id UUID DEFAULT NULL,
            PRIMARY KEY (id)
        )');
        $this->addSql('DO $$ BEGIN ALTER TABLE storefront_footer_social_link ADD CONSTRAINT FK_FOOTER_SOCIAL_ICON FOREIGN KEY (icon_media_id) REFERENCES cms_media_asset (id) ON DELETE SET NULL NOT DEFERRABLE; EXCEPTION WHEN duplicate_object THEN NULL; END $$;');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS storefront_footer_social_link');
        $this->addSql('DROP TABLE IF EXISTS storefront_footer_settings');
        $this->addSql('ALTER TABLE storefront_footer_link DROP CONSTRAINT IF EXISTS FK_FOOTER_LINK_PARENT');
        $this->addSql('ALTER TABLE storefront_footer_link DROP COLUMN IF EXISTS parent_id');
        $this->addSql('ALTER TABLE storefront_footer_link DROP COLUMN IF EXISTS link_kind');
        $this->addSql('ALTER TABLE storefront_footer_link DROP COLUMN IF EXISTS visible');
        $this->addSql('ALTER TABLE storefront_footer_column DROP COLUMN IF EXISTS visible');
    }
}