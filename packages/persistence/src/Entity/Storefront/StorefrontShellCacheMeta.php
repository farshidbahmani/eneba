<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

/** Singleton revision counter — bumps when shell payload (nav/footer) changes; used for HTTP/API caching. */
#[ORM\Entity]
#[ORM\Table(name: 'storefront_shell_cache')]
class StorefrontShellCacheMeta
{
    public const SINGLETON_ID = '00000000-0000-4000-8000-000000000099';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column]
    private int $revision = 1;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function bump(): void
    {
        ++$this->revision;
    }
}