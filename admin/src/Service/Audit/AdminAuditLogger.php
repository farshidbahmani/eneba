<?php

declare(strict_types=1);

namespace App\Service\Audit;

use App\Entity\AdminAuditLog;
use App\Entity\AdminUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class AdminAuditLogger
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param array<string, mixed>|null $changes
     */
    public function record(
        AdminUser $actor,
        string $entityType,
        string $entityId,
        string $action,
        ?array $changes = null,
    ): void {
        $entry = new AdminAuditLog(
            Uuid::v4(),
            $actor->getEmail(),
            $entityType,
            $entityId,
            $action,
            $changes,
        );

        $this->entityManager->persist($entry);
        $this->entityManager->flush();
    }
}