<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261127203000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Storefront shell cache revision singleton (navigation/footer cache busting).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE storefront_shell_cache (id UUID NOT NULL, revision INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql("INSERT INTO storefront_shell_cache (id, revision) VALUES ('00000000-0000-4000-8000-000000000099', 1)");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE storefront_shell_cache');
    }
}