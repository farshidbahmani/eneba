<?php

declare(strict_types=1);

namespace Marketplace\Persistence\Entity\Storefront;

use Marketplace\Persistence\Entity\Catalog\Product;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'storefront_product_collection_item')]
class ProductCollectionItem
{
    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: ProductCollection::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ProductCollection $collection;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Product $product;

    #[ORM\Column]
    private int $sortOrder = 0;

    public function __construct(Uuid $id, ProductCollection $collection, Product $product)
    {
        $this->id = $id;
        $this->collection = $collection;
        $this->product = $product;
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getCollection(): ProductCollection
    {
        return $this->collection;
    }

    public function setCollection(ProductCollection $collection): void
    {
        $this->collection = $collection;
    }

    public function getProduct(): Product
    {
        return $this->product;
    }

    public function setProduct(Product $product): void
    {
        $this->product = $product;
    }

    public function setSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }
}