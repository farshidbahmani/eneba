<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Product PDP metadata + product type (ADR-0018, ADR-0124, ADR-0008).
 */
final class Version20261128080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Extend catalog_product with PDP metadata and product_type.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS description TEXT NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS full_cover_url VARCHAR(512) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS release_date DATE NOT NULL DEFAULT \'2000-01-01\'');
        $this->addSql('ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS publisher VARCHAR(255) NOT NULL DEFAULT \'\'');
        $this->addSql('ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS developer VARCHAR(255) DEFAULT NULL');
        $this->addSql("ALTER TABLE catalog_product ADD COLUMN IF NOT EXISTS product_type VARCHAR(32) NOT NULL DEFAULT 'game_key'");

        $this->addSql(<<<'SQL'
            UPDATE catalog_product
            SET
                description = COALESCE(NULLIF(description, ''), title || ' — demo catalog product.'),
                full_cover_url = COALESCE(NULLIF(full_cover_url, ''), thumbnail_url),
                publisher = COALESCE(NULLIF(publisher, ''), 'Demo Publisher')
            WHERE description = '' OR full_cover_url = '' OR publisher = ''
SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS product_type');
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS developer');
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS publisher');
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS release_date');
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS full_cover_url');
        $this->addSql('ALTER TABLE catalog_product DROP COLUMN IF EXISTS description');
    }
}