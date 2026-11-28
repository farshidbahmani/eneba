<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_product_collection')]
class ProductCollection
{
    public const RULE_SALES_RANK = 'sales_rank';
    public const RULE_DEAL_CURATION = 'deal_curation';
    public const RULE_MANUAL = 'manual';

    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\Column(length: 64, unique: true)]
    private string $slug;

    #[ORM\Column(length: 32)]
    private string $ruleType;

    /** @var Collection<int, ProductCollectionItem> */
    #[ORM\OneToMany(targetEntity: ProductCollectionItem::class, mappedBy: 'collection', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['sortOrder' => 'ASC'])]
    private Collection $items;

    public function __construct(Uuid $id, string $slug, string $ruleType)
    {
        $this->id = $id;
        $this->slug = $slug;
        $this->ruleType = $ruleType;
        $this->items = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getRuleType(): string
    {
        return $this->ruleType;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function setRuleType(string $ruleType): void
    {
        $this->ruleType = $ruleType;
    }

    /** @return Collection<int, ProductCollectionItem> */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(ProductCollectionItem $item): void
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setCollection($this);
        }
    }
}