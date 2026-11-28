<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Catalog + storefront DDL (formerly backend-owned; now applied only from admin/).
 */
final class Version20261126193220 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Catalog + storefront tables (PostgreSQL UUID; ADR-0200).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS catalog_product (id UUID NOT NULL, title VARCHAR(255) NOT NULL, thumbnail_url VARCHAR(512) NOT NULL, platform VARCHAR(32) NOT NULL, region VARCHAR(32) NOT NULL, genre VARCHAR(32) NOT NULL, sales_count INT NOT NULL, is_deal BOOLEAN NOT NULL, reference_price_cents INT DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE IF NOT EXISTS catalog_offer (id UUID NOT NULL, seller_name VARCHAR(255) NOT NULL, price_cents INT NOT NULL, availability VARCHAR(32) NOT NULL, product_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_90C5E6874584665A ON catalog_offer (product_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_homepage_section (id UUID NOT NULL, type VARCHAR(32) NOT NULL, title VARCHAR(255) DEFAULT NULL, sort_order INT NOT NULL, visible BOOLEAN NOT NULL, hide_when_empty BOOLEAN NOT NULL, product_collection_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_EFD425A28BA44A0F ON storefront_homepage_section (product_collection_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_product_collection (id UUID NOT NULL, slug VARCHAR(64) NOT NULL, rule_type VARCHAR(32) NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX IF NOT EXISTS UNIQ_5828BAE7989D9B62 ON storefront_product_collection (slug)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_banner_slide (id UUID NOT NULL, sort_order INT NOT NULL, visible BOOLEAN NOT NULL, image_url VARCHAR(512) NOT NULL, href VARCHAR(512) NOT NULL, headline VARCHAR(255) DEFAULT NULL, subheadline VARCHAR(512) DEFAULT NULL, cta_label VARCHAR(255) DEFAULT NULL, section_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_F21C61A7D823E37A ON storefront_banner_slide (section_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_category_shortcut (id UUID NOT NULL, genre VARCHAR(32) NOT NULL, label VARCHAR(255) NOT NULL, sort_order INT NOT NULL, visible BOOLEAN NOT NULL, section_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_4339B50CD823E37A ON storefront_category_shortcut (section_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_footer_column (id UUID NOT NULL, title VARCHAR(255) DEFAULT NULL, sort_order INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_footer_link (id UUID NOT NULL, label VARCHAR(255) NOT NULL, href VARCHAR(512) NOT NULL, sort_order INT NOT NULL, column_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_F454EDF5BE8E8ED5 ON storefront_footer_link (column_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_navigation_item (id UUID NOT NULL, label VARCHAR(255) NOT NULL, link_kind VARCHAR(32) NOT NULL, href VARCHAR(512) DEFAULT NULL, sort_order INT NOT NULL, visible BOOLEAN NOT NULL, parent_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_25694D46727ACA70 ON storefront_navigation_item (parent_id)');
        $this->addSql('CREATE TABLE IF NOT EXISTS storefront_product_collection_item (id UUID NOT NULL, sort_order INT NOT NULL, collection_id UUID NOT NULL, product_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_EE392030514956FD ON storefront_product_collection_item (collection_id)');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_EE3920304584665A ON storefront_product_collection_item (product_id)');

        $this->addFk('ALTER TABLE catalog_offer ADD CONSTRAINT FK_90C5E6874584665A FOREIGN KEY (product_id) REFERENCES catalog_product (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_banner_slide ADD CONSTRAINT FK_F21C61A7D823E37A FOREIGN KEY (section_id) REFERENCES storefront_homepage_section (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_category_shortcut ADD CONSTRAINT FK_4339B50CD823E37A FOREIGN KEY (section_id) REFERENCES storefront_homepage_section (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_footer_link ADD CONSTRAINT FK_F454EDF5BE8E8ED5 FOREIGN KEY (column_id) REFERENCES storefront_footer_column (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_homepage_section ADD CONSTRAINT FK_EFD425A28BA44A0F FOREIGN KEY (product_collection_id) REFERENCES storefront_product_collection (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_navigation_item ADD CONSTRAINT FK_25694D46727ACA70 FOREIGN KEY (parent_id) REFERENCES storefront_navigation_item (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_product_collection_item ADD CONSTRAINT FK_EE392030514956FD FOREIGN KEY (collection_id) REFERENCES storefront_product_collection (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addFk('ALTER TABLE storefront_product_collection_item ADD CONSTRAINT FK_EE3920304584665A FOREIGN KEY (product_id) REFERENCES catalog_product (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_offer DROP CONSTRAINT IF EXISTS FK_90C5E6874584665A');
        $this->addSql('ALTER TABLE storefront_banner_slide DROP CONSTRAINT IF EXISTS FK_F21C61A7D823E37A');
        $this->addSql('ALTER TABLE storefront_category_shortcut DROP CONSTRAINT IF EXISTS FK_4339B50CD823E37A');
        $this->addSql('ALTER TABLE storefront_footer_link DROP CONSTRAINT IF EXISTS FK_F454EDF5BE8E8ED5');
        $this->addSql('ALTER TABLE storefront_homepage_section DROP CONSTRAINT IF EXISTS FK_EFD425A28BA44A0F');
        $this->addSql('ALTER TABLE storefront_navigation_item DROP CONSTRAINT IF EXISTS FK_25694D46727ACA70');
        $this->addSql('ALTER TABLE storefront_product_collection_item DROP CONSTRAINT IF EXISTS FK_EE392030514956FD');
        $this->addSql('ALTER TABLE storefront_product_collection_item DROP CONSTRAINT IF EXISTS FK_EE3920304584665A');
        $this->addSql('DROP TABLE IF EXISTS catalog_offer');
        $this->addSql('DROP TABLE IF EXISTS storefront_product_collection_item');
        $this->addSql('DROP TABLE IF EXISTS storefront_banner_slide');
        $this->addSql('DROP TABLE IF EXISTS storefront_category_shortcut');
        $this->addSql('DROP TABLE IF EXISTS storefront_footer_link');
        $this->addSql('DROP TABLE IF EXISTS storefront_navigation_item');
        $this->addSql('DROP TABLE IF EXISTS storefront_homepage_section');
        $this->addSql('DROP TABLE IF EXISTS storefront_footer_column');
        $this->addSql('DROP TABLE IF EXISTS storefront_product_collection');
        $this->addSql('DROP TABLE IF EXISTS catalog_product');
    }

    private function addFk(string $sql): void
    {
        $this->addSql('DO $$ BEGIN '.$sql.'; EXCEPTION WHEN duplicate_object THEN NULL; END $$;');
    }
}