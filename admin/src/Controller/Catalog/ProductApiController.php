<?php

declare(strict_types=1);

namespace App\Controller\Catalog;

use App\Service\Catalog\CatalogProductPayloadBuilder;
use App\Service\Catalog\CatalogProductService;
use Marketplace\Persistence\Entity\Catalog\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Uid\Uuid;

/**
 * Staff catalog write API (not public Discovery; ADR-0105).
 */
#[Route('/api/catalog/products')]
#[IsGranted('ROLE_CONTENT_MANAGER')]
final class ProductApiController extends AbstractController
{
    public function __construct(
        private readonly CatalogProductService $catalogProducts,
        private readonly CatalogProductPayloadBuilder $payloadBuilder,
    ) {
    }

    #[Route('', name: 'admin_api_catalog_products_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = array_map(
            fn (Product $p) => $this->payloadBuilder->toArray($p),
            $this->catalogProducts->allOrderedByTitle(),
        );

        return new JsonResponse(['items' => $items]);
    }

    #[Route('/{id}', name: 'admin_api_catalog_products_get', methods: ['GET'])]
    public function get(Product $product): JsonResponse
    {
        return new JsonResponse($this->payloadBuilder->toArray($product));
    }

    #[Route('', name: 'admin_api_catalog_products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $payload = $this->decodeJson($request);
        if ($payload === null) {
            return new JsonResponse(['errors' => ['Invalid JSON body.']], Response::HTTP_BAD_REQUEST);
        }

        $product = new Product(Uuid::v7());
        $this->catalogProducts->applyWritePayload($product, $payload, isCreate: true);

        $result = $this->catalogProducts->save($product, isCreate: true);
        if (!$result['ok']) {
            return new JsonResponse(['errors' => $result['errors']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse($this->payloadBuilder->toArray($product), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'admin_api_catalog_products_update', methods: ['PUT', 'PATCH'])]
    public function update(Request $request, Product $product): JsonResponse
    {
        $payload = $this->decodeJson($request);
        if ($payload === null) {
            return new JsonResponse(['errors' => ['Invalid JSON body.']], Response::HTTP_BAD_REQUEST);
        }

        $this->catalogProducts->applyWritePayload($product, $payload, isCreate: false);

        $result = $this->catalogProducts->save($product, isCreate: false);
        if (!$result['ok']) {
            return new JsonResponse(['errors' => $result['errors']], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return new JsonResponse($this->payloadBuilder->toArray($product));
    }

    #[Route('/{id}', name: 'admin_api_catalog_products_delete', methods: ['DELETE'])]
    public function delete(Product $product): JsonResponse
    {
        $this->catalogProducts->delete($product);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /** @return array<string, mixed>|null */
    private function decodeJson(Request $request): ?array
    {
        $data = json_decode($request->getContent() ?: '', true);

        return \is_array($data) ? $data : null;
    }
}