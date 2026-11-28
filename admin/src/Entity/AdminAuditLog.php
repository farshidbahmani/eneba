<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'admin_audit_log')]
class AdminAuditLog
{
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 180)]
    private string $actorEmail;

    #[ORM\Column(length: 64)]
    private string $entityType;

    #[ORM\Column(length: 64)]
    private string $entityId;

    #[ORM\Column(length: 16)]
    private string $action;

    /** @var array<string, mixed>|null */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $changes = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed>|null $changes
     */
    public function __construct(
        Uuid $id,
        string $actorEmail,
        string $entityType,
        string $entityId,
        string $action,
        ?array $changes = null,
    ) {
        $this->id = $id;
        $this->actorEmail = $actorEmail;
        $this->entityType = $entityType;
        $this->entityId = $entityId;
        $this->action = $action;
        $this->changes = $changes;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getActorEmail(): string
    {
        return $this->actorEmail;
    }

    public function getEntityType(): string
    {
        return $this->entityType;
    }

    public function getEntityId(): string
    {
        return $this->entityId;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}