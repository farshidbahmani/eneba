<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128190000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store Stripe webhook payloads and handled_at for async inbox processing.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stripe_webhook_event RENAME COLUMN processed_at TO received_at');
        $this->addSql("ALTER TABLE stripe_webhook_event ADD payload JSON NOT NULL DEFAULT '{}'");
        $this->addSql('ALTER TABLE stripe_webhook_event ADD handled_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL');
        $this->addSql('UPDATE stripe_webhook_event SET handled_at = received_at, payload = \'{}\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE stripe_webhook_event DROP handled_at');
        $this->addSql('ALTER TABLE stripe_webhook_event DROP payload');
        $this->addSql('ALTER TABLE stripe_webhook_event RENAME COLUMN received_at TO processed_at');
    }
}