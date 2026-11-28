<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261127233000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Homepage category nav: icon_url replaced by JSON icon_config (image or inline SVG).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE storefront_homepage_category_nav_item ADD icon_config JSON DEFAULT NULL');
        $this->addSql(<<<'SQL'
            UPDATE storefront_homepage_category_nav_item
            SET icon_config = json_build_object('type', 'image', 'imageUrl', icon_url)
            WHERE icon_config IS NULL
            SQL);
        $this->addSql('ALTER TABLE storefront_homepage_category_nav_item ALTER COLUMN icon_config SET NOT NULL');
        $this->addSql('ALTER TABLE storefront_homepage_category_nav_item DROP COLUMN icon_url');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE storefront_homepage_category_nav_item ADD icon_url VARCHAR(512) DEFAULT \'\' NOT NULL');
        $this->addSql(<<<'SQL'
            UPDATE storefront_homepage_category_nav_item
            SET icon_url = COALESCE(icon_config->>'imageUrl', '')
            SQL);
        $this->addSql('ALTER TABLE storefront_homepage_category_nav_item DROP COLUMN icon_config');
    }
}