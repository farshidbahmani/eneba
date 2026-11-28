<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index commerce_order.stripe_payment_intent_id for webhook order resolution.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'CREATE UNIQUE INDEX uniq_commerce_order_stripe_pi ON commerce_order (stripe_payment_intent_id) '
            ."WHERE stripe_payment_intent_id IS NOT NULL AND stripe_payment_intent_id <> ''",
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_commerce_order_stripe_pi');
    }
}