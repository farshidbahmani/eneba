<?php

declare(strict_types=1);

namespace App\Controller\Catalog;

use App\Entity\AdminUser;
use App\Form\ProductCollectionFormType;
use App\Repository\Catalog\ProductCollectionRepository;
use App\Repository\Catalog\ProductRepository;
use App\Service\Audit\AdminAuditLogger;
use Doctrine\ORM\EntityManagerInterface;
use Marketplace\Persistence\Entity\Catalog\Product;
use Marketplace\Persistence\Entity\Storefront\ProductCollection;
use Marketplace\Persistence\Entity\Storefront\ProductCollectionItem;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/catalog/collections')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class ProductCollectionController extends AbstractController
{
    public function __construct(
        private readonly ProductCollectionRepository $collections,
        private readonly ProductRepository $products,
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminAuditLogger $auditLogger,
    ) {
    }

    #[Route('', name: 'admin_catalog_collections_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/catalog/collections/index.html.twig', [
            'collections' => $this->collections->findAllOrderedBySlug(),
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_catalog_collections_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ProductCollection $collection, #[CurrentUser] AdminUser $user): Response
    {
        $form = $this->createForm(ProductCollectionFormType::class, $collection);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $slug = trim($collection->getSlug());
            if ($slug === '') {
                $this->addFlash('error', 'Slug is required.');
            } else {
                $collection->setSlug($slug);
                $this->entityManager->flush();
                $this->auditLogger->record(
                    $user,
                    'storefront_product_collection',
                    $collection->getId()->toRfc4122(),
                    'update',
                    ['slug' => $collection->getSlug()],
                );
                $this->addFlash('success', 'Collection saved.');

                return $this->redirectToRoute('admin_catalog_collections_index');
            }
        }

        return $this->render('admin/catalog/collections/edit.html.twig', [
            'collection' => $collection,
            'form' => $form,
            'products' => $this->products->findAllOrderedByTitle(),
        ]);
    }

    #[Route('/{id}/items', name: 'admin_catalog_collections_items', methods: ['POST'])]
    public function addItem(Request $request, ProductCollection $collection, #[CurrentUser] AdminUser $user): Response
    {
        if ($collection->getRuleType() !== ProductCollection::RULE_MANUAL) {
            $this->addFlash('error', 'Only manual collections accept explicit product rows.');

            return $this->redirectToRoute('admin_catalog_collections_edit', ['id' => $collection->getId()]);
        }

        if (!$this->isCsrfTokenValid('collection_item'.$collection->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $productId = (string) $request->request->get('product_id');
        try {
            $product = $this->products->find(Uuid::fromString($productId));
        } catch (\InvalidArgumentException) {
            $product = null;
        }

        if (!$product instanceof Product) {
            $this->addFlash('error', 'Choose a valid product.');

            return $this->redirectToRoute('admin_catalog_collections_edit', ['id' => $collection->getId()]);
        }

        foreach ($collection->getItems() as $existing) {
            if ($existing->getProduct()->getId()->equals($product->getId())) {
                $this->addFlash('error', 'Product is already in this collection.');

                return $this->redirectToRoute('admin_catalog_collections_edit', ['id' => $collection->getId()]);
            }
        }

        $maxSort = -1;
        foreach ($collection->getItems() as $item) {
            $maxSort = max($maxSort, $item->getSortOrder());
        }

        $item = new ProductCollectionItem(Uuid::v7(), $collection, $product);
        $item->setSortOrder($maxSort + 1);
        $collection->addItem($item);
        $this->entityManager->persist($item);
        $this->entityManager->flush();

        $this->auditLogger->record(
            $user,
            'storefront_product_collection_item',
            $item->getId()->toRfc4122(),
            'create',
            ['collection' => $collection->getSlug(), 'product' => $product->getTitle()],
        );
        $this->addFlash('success', 'Product added to collection.');

        return $this->redirectToRoute('admin_catalog_collections_edit', ['id' => $collection->getId()]);
    }

    #[Route('/{id}/items/{item}/delete', name: 'admin_catalog_collections_items_delete', methods: ['POST'])]
    public function removeItem(
        Request $request,
        ProductCollection $collection,
        ProductCollectionItem $item,
        #[CurrentUser] AdminUser $user,
    ): Response {
        if (!$item->getCollection()->getId()->equals($collection->getId())) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('delete_item'.$item->getId()->toRfc4122(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $itemId = $item->getId()->toRfc4122();
        $this->entityManager->remove($item);
        $this->entityManager->flush();
        $this->auditLogger->record($user, 'storefront_product_collection_item', $itemId, 'delete');
        $this->addFlash('success', 'Removed product from collection.');

        return $this->redirectToRoute('admin_catalog_collections_edit', ['id' => $collection->getId()]);
    }
}