<?php

declare(strict_types=1);

namespace App\Controller\Catalog;

use App\Entity\AdminUser;
use App\Form\ProductFormType;
use App\Service\Audit\AdminAuditLogger;
use App\Service\Catalog\CatalogProductService;
use App\Service\Media\StoredMediaUrlResolver;
use Marketplace\Persistence\Catalog\CatalogFacets;
use Marketplace\Persistence\Entity\Catalog\Offer;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

#[Route('/catalog/products')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class ProductController extends AbstractController
{
    public function __construct(
        private readonly CatalogProductService $catalogProducts,
        private readonly AdminAuditLogger $auditLogger,
        private readonly StoredMediaUrlResolver $mediaUrls,
    ) {
    }

    #[Route('', name: 'admin_catalog_products_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/catalog/products/index.html.twig', [
            'products' => $this->catalogProducts->allOrderedByTitle(),
        ]);
    }

    #[Route('/new', name: 'admin_catalog_products_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] AdminUser $user): Response
    {
        $product = new Product(Uuid::v7());
        $product->setTitle('');
        $product->setDescription('');
        $product->setThumbnailUrl('');
        $product->setFullCoverUrl('');
        $product->setPlatform(CatalogFacets::PLATFORMS[0]);
        $product->setRegion(CatalogFacets::REGIONS[0]);
        $product->setGenre(CatalogFacets::GENRES[0]);
        $product->setPublisher('');
        $product->addOffer(new Offer(Uuid::v7(), $product));

        return $this->handleProductForm($request, $user, $product, 'Add product', isCreate: true);
    }

    #[Route('/{id}/edit', name: 'admin_catalog_products_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Product $product, #[CurrentUser] AdminUser $user): Response
    {
        return $this->handleProductForm($request, $user, $product, 'Edit product', isCreate: false);
    }

    #[Route('/{id}/delete', name: 'admin_catalog_products_delete', methods: ['POST'])]
    public function delete(Request $request, Product $product, #[CurrentUser] AdminUser $user): Response
    {
        $tokenId = 'delete'.$product->getId()->toRfc4122();
        if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $id = $product->getId()->toRfc4122();
        $title = $product->getTitle();
        $this->catalogProducts->delete($product);
        $this->auditLogger->record($user, 'catalog_product', $id, 'delete', ['title' => $title]);
        $this->addFlash('success', 'Product deleted.');

        return $this->redirectToRoute('admin_catalog_products_index');
    }

    private function handleProductForm(
        Request $request,
        AdminUser $user,
        Product $product,
        string $heading,
        bool $isCreate,
    ): Response {
        $form = $this->createForm(ProductFormType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $dev = $product->getDeveloper();
            if ($dev !== null && trim($dev) === '') {
                $product->setDeveloper(null);
            }

            $result = $this->catalogProducts->save($product, $isCreate);
            if (!$result['ok']) {
                foreach ($result['errors'] as $error) {
                    $this->addFlash('error', $error);
                }
            } else {
                $id = $product->getId()->toRfc4122();
                $this->auditLogger->record(
                    $user,
                    'catalog_product',
                    $id,
                    $isCreate ? 'create' : 'update',
                    ['title' => $product->getTitle()],
                );
                $this->addFlash('success', $isCreate ? 'Product created.' : 'Product saved.');
                if ($isCreate) {
                    return $this->redirectToRoute('admin_catalog_products_edit', ['id' => $id]);
                }

                return $this->redirectToRoute('admin_catalog_products_index');
            }
        }

        $thumbRaw = $product->getThumbnailUrl();
        $thumb = $thumbRaw !== '' ? $this->mediaUrls->resolve($thumbRaw) : null;

        return $this->render('admin/catalog/products/edit.html.twig', [
            'heading' => $heading,
            'product' => $product,
            'form' => $form,
            'thumbnailPreview' => $thumb,
        ]);
    }
}