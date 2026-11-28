# Messenger workers

## Start RabbitMQ (local)

```bash
docker compose -f backend/compose.yaml up -d rabbitmq redis database mailer
```

Management UI: http://localhost:15672 (user/password from `RABBITMQ_USER` / `RABBITMQ_PASSWORD`).

## Run consumers

From `backend/`:

```bash
php bin/console messenger:consume webhooks mail reservations scheduler_default -vv
```

Stop with `Ctrl+C` or `--time-limit=3600`.

## Inspect failures

```bash
php bin/console messenger:failed:show
php bin/console messenger:failed:retry
```

## Queues

| Queue | Responsibility |
| --- | --- |
| `marketplace.webhooks` | Stripe webhook business processing |
| `marketplace.mail` | Outbound email |
| `marketplace.reservations` | Reservation TTL sweep |
| `marketplace.failed` | Dead-letter / failure transport |