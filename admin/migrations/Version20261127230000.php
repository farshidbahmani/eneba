<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261127230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Homepage category navigation items (icon bar below hero banner).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE storefront_homepage_category_nav_item (id UUID NOT NULL, label VARCHAR(255) NOT NULL, link_kind VARCHAR(32) NOT NULL, href VARCHAR(512) NOT NULL, icon_url VARCHAR(512) DEFAULT \'\' NOT NULL, sort_order INT NOT NULL, visible BOOLEAN NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE storefront_homepage_category_nav_item');
    }
}