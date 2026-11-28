<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261128140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Buyer identity, carts, checkout, orders, inventory keys, Stripe events (commerce MVP).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE identity_buyer (id UUID NOT NULL, email VARCHAR(180) NOT NULL, password VARCHAR(255) NOT NULL, failed_login_attempts INT NOT NULL, locked_until TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_identity_buyer_email ON identity_buyer (email)');

        $this->addSql('CREATE TABLE identity_password_reset_token (id UUID NOT NULL, buyer_id UUID NOT NULL, token_hash VARCHAR(64) NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, used_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_reset_token_buyer ON identity_password_reset_token (buyer_id)');
        $this->addSql('ALTER TABLE identity_password_reset_token ADD CONSTRAINT fk_reset_buyer FOREIGN KEY (buyer_id) REFERENCES identity_buyer (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE order_cart (id UUID NOT NULL, buyer_id UUID DEFAULT NULL, session_key VARCHAR(128) DEFAULT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE UNIQUE INDEX uniq_order_cart_buyer ON order_cart (buyer_id) WHERE buyer_id IS NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_order_cart_session ON order_cart (session_key) WHERE session_key IS NOT NULL');
        $this->addSql('ALTER TABLE order_cart ADD CONSTRAINT fk_cart_buyer FOREIGN KEY (buyer_id) REFERENCES identity_buyer (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE order_cart_line (cart_id UUID NOT NULL, offer_id UUID NOT NULL, quantity INT NOT NULL, PRIMARY KEY (cart_id, offer_id))');
        $this->addSql('ALTER TABLE order_cart_line ADD CONSTRAINT fk_cart_line_cart FOREIGN KEY (cart_id) REFERENCES order_cart (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE order_cart_line ADD CONSTRAINT fk_cart_line_offer FOREIGN KEY (offer_id) REFERENCES catalog_offer (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE checkout_review (id UUID NOT NULL, buyer_id UUID NOT NULL, payload JSON NOT NULL, expires_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, consumed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (id))');
        $this->addSql('ALTER TABLE checkout_review ADD CONSTRAINT fk_review_buyer FOREIGN KEY (buyer_id) REFERENCES identity_buyer (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE commerce_order (id UUID NOT NULL, buyer_id UUID NOT NULL, status VARCHAR(32) NOT NULL, payment_status VARCHAR(32) NOT NULL, fulfillment_status VARCHAR(32) NOT NULL, total_cents INT NOT NULL, placed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, reservation_expires_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL, stripe_payment_intent_id VARCHAR(255) DEFAULT NULL, stripe_client_secret VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_commerce_order_buyer ON commerce_order (buyer_id)');
        $this->addSql('ALTER TABLE commerce_order ADD CONSTRAINT fk_order_buyer FOREIGN KEY (buyer_id) REFERENCES identity_buyer (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE commerce_order_line (id UUID NOT NULL, order_id UUID NOT NULL, offer_id UUID NOT NULL, product_id UUID NOT NULL, product_title VARCHAR(255) NOT NULL, platform VARCHAR(32) NOT NULL, region VARCHAR(32) NOT NULL, genre VARCHAR(32) NOT NULL, seller_name VARCHAR(255) NOT NULL, thumbnail_url VARCHAR(512) NOT NULL, quantity INT NOT NULL, unit_price_cents INT NOT NULL, line_total_cents INT NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_order_line_order ON commerce_order_line (order_id)');
        $this->addSql('ALTER TABLE commerce_order_line ADD CONSTRAINT fk_order_line_order FOREIGN KEY (order_id) REFERENCES commerce_order (id) ON DELETE CASCADE NOT DEFERRABLE');

        $this->addSql('CREATE TABLE inventory_digital_key (id UUID NOT NULL, offer_id UUID NOT NULL, ciphertext TEXT NOT NULL, nonce VARCHAR(64) NOT NULL, key_version INT NOT NULL, state VARCHAR(32) NOT NULL, reserved_order_id UUID DEFAULT NULL, order_line_id UUID DEFAULT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_digital_key_offer_state ON inventory_digital_key (offer_id, state)');
        $this->addSql('ALTER TABLE inventory_digital_key ADD CONSTRAINT fk_key_offer FOREIGN KEY (offer_id) REFERENCES catalog_offer (id) ON DELETE CASCADE NOT DEFERRABLE');
        $this->addSql('ALTER TABLE inventory_digital_key ADD CONSTRAINT fk_key_reserved_order FOREIGN KEY (reserved_order_id) REFERENCES commerce_order (id) ON DELETE SET NULL NOT DEFERRABLE');
        $this->addSql('ALTER TABLE inventory_digital_key ADD CONSTRAINT fk_key_order_line FOREIGN KEY (order_line_id) REFERENCES commerce_order_line (id) ON DELETE SET NULL NOT DEFERRABLE');

        $this->addSql('CREATE TABLE stripe_webhook_event (event_id VARCHAR(255) NOT NULL, processed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, PRIMARY KEY (event_id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE stripe_webhook_event');
        $this->addSql('DROP TABLE inventory_digital_key');
        $this->addSql('DROP TABLE commerce_order_line');
        $this->addSql('DROP TABLE commerce_order');
        $this->addSql('DROP TABLE checkout_review');
        $this->addSql('DROP TABLE order_cart_line');
        $this->addSql('DROP TABLE order_cart');
        $this->addSql('DROP TABLE identity_password_reset_token');
        $this->addSql('DROP TABLE identity_buyer');
    }
}