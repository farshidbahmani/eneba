<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128180000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add commerce_order.stripe_checkout_session_id for Stripe Hosted Checkout.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commerce_order ADD stripe_checkout_session_id VARCHAR(255) DEFAULT NULL');
        $this->addSql(
            'CREATE UNIQUE INDEX uniq_commerce_order_stripe_cs ON commerce_order (stripe_checkout_session_id) '
            ."WHERE stripe_checkout_session_id IS NOT NULL AND stripe_checkout_session_id <> ''",
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_commerce_order_stripe_cs');
        $this->addSql('ALTER TABLE commerce_order DROP stripe_checkout_session_id');
    }
}