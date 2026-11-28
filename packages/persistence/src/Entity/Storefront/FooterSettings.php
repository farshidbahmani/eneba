<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\ORM\Mapping as ORM;
use Marketplace\Persistence\Entity\Cms\MediaAsset;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_footer_settings')]
class FooterSettings
{
    public const SINGLETON_ID = 'f2000000-0000-4000-8000-000000000001';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: MediaAsset::class)]
    #[ORM\JoinColumn(name: 'logo_media_id', onDelete: 'SET NULL')]
    private ?MediaAsset $logo = null;

    #[ORM\Column(length: 512, nullable: true)]
    private ?string $copyrightText = null;

    public function __construct(Uuid $id)
    {
        $this->id = $id;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getLogo(): ?MediaAsset
    {
        return $this->logo;
    }

    public function setLogo(?MediaAsset $logo): void
    {
        $this->logo = $logo;
    }

    public function getCopyrightText(): ?string
    {
        return $this->copyrightText;
    }

    public function setCopyrightText(?string $copyrightText): void
    {
        $this->copyrightText = $copyrightText;
    }
}