<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Payment;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'stripe_webhook_event')]
class StripeWebhookEvent
{
    #[ORM\Id]
    #[ORM\Column(length: 255)]
    private string $eventId;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $receivedAt;

    /** @var array<string, mixed> */
    #[ORM\Column(type: Types::JSON)]
    private array $payload = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $handledAt = null;

    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(string $eventId, \DateTimeImmutable $receivedAt, array $payload = [])
    {
        $this->eventId = $eventId;
        $this->receivedAt = $receivedAt;
        $this->payload = $payload;
    }

    public function getEventId(): string
    {
        return $this->eventId;
    }

    public function getReceivedAt(): \DateTimeImmutable
    {
        return $this->receivedAt;
    }

    /** @return array<string, mixed> */
    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getHandledAt(): ?\DateTimeImmutable
    {
        return $this->handledAt;
    }

    public function markHandled(\DateTimeImmutable $at): void
    {
        $this->handledAt = $at;
    }

    public function isHandled(): bool
    {
        return $this->handledAt !== null;
    }
}