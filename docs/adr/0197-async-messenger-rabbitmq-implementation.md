# Async Messenger and RabbitMQ (implemented)

**Status:** accepted (2026-11-28)  
**Supersedes in part:** planned-only RabbitMQ wiring in ADR-0066 (now executable in `backend/compose.yaml`).

## Transports and queues

| Transport name | AMQP exchange | Queue | Messages |
| --- | --- | --- | --- |
| `webhooks` | `marketplace.webhooks` (direct) | `marketplace.webhooks` | `ProcessStripeWebhookMessage` |
| `mail` | `marketplace.mail` (direct) | `marketplace.mail` | `Symfony\Component\Mailer\Messenger\SendEmailMessage` |
| `reservations` | `marketplace.reservations` (direct) | `marketplace.reservations` | `ScanExpiredReservationsMessage` |
| `failed` | `marketplace.failed` (fanout) | `marketplace.failed` | failed envelopes |
| `scheduler_default` | (scheduler) | — | recurring schedule ticks |

`when@test` forces `sync://` on webhook/mail/reservation transports so PHPUnit does not require a broker.

## Flow guarantees

- **Stripe webhooks:** HTTP controller verifies signature → `StripeWebhookIngestionService` persists inbox row (`stripe_webhook_event.payload`, `handled_at` null) → dispatch queue → worker calls `StripeWebhookProcessor::processStoredEvent` (idempotent via `handled_at`).
- **Transport outage:** ingestion falls back to synchronous `processStoredEvent`.
- **Reservations:** Scheduler every 1 minute dispatches `ScanExpiredReservationsMessage` → `ReservationExpirationService` expires `pending_payment` orders past `reservation_expires_at` with row locks; paid/fulfilled orders skipped.
- **Email:** `MailerInterface::send()` routed to `mail` transport with retries.

## Workers (local)

```bash
docker compose -f backend/compose.yaml up -d rabbitmq
cd backend
php bin/console messenger:consume webhooks mail reservations scheduler_default -vv
```

Failed messages: `php bin/console messenger:failed:show` / `messenger:failed:retry`.

## Environment

`MESSENGER_TRANSPORT_DSN=amqp://USER:PASS@127.0.0.1:5672/%2f/messages`  
Compose defaults: `RABBITMQ_USER=marketplace`, `RABBITMQ_PASSWORD=marketplace_dev_only` (override via env, never commit production secrets).