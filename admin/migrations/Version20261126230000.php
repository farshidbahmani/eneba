<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126230000 extends AbstractMigration
{
  public function getDescription(): string
  {
    return 'JSONB setting table for extensible CMS configuration (general, cloudflare_r2).';
  }

  public function up(Schema $schema): void
  {
    $this->addSql('CREATE TABLE setting (id UUID NOT NULL, "key" VARCHAR(128) NOT NULL, value JSONB NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
    $this->addSql('CREATE UNIQUE INDEX uniq_setting_key ON setting ("key")');

    $general = '{"site_name":"","site_description":"","logo":null,"favicon":null,"contact_email":"","contact_phone":""}';
    $r2 = '{"account_id":"","access_key_id":"","secret_access_key":"","bucket_name":"","endpoint":"","public_url":""}';

    $this->addSql(
      'INSERT INTO setting (id, "key", value, created_at, updated_at) VALUES '
      . "('00000000-0000-4000-8000-000000000010', 'general', '".$general."'::jsonb, NOW(), NOW()), "
      . "('00000000-0000-4000-8000-000000000011', 'cloudflare_r2', '".$r2."'::jsonb, NOW(), NOW()) "
      . 'ON CONFLICT ("key") DO NOTHING'
    );
  }

  public function down(Schema $schema): void
  {
    $this->addSql('DROP TABLE setting');
  }
}