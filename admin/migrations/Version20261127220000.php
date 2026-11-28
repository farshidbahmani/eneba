<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261127220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Storefront banner slide: separate collapsed and expanded image URLs.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE storefront_banner_slide ADD collapsed_image_url VARCHAR(512) DEFAULT \'\' NOT NULL');
        $this->addSql('UPDATE storefront_banner_slide SET collapsed_image_url = image_url');
        $this->addSql('ALTER TABLE storefront_banner_slide RENAME COLUMN image_url TO expanded_image_url');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE storefront_banner_slide RENAME COLUMN expanded_image_url TO image_url');
        $this->addSql('ALTER TABLE storefront_banner_slide DROP COLUMN collapsed_image_url');
    }
}