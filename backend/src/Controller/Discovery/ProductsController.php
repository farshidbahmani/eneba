<?php

declare(strict_types=1);

namespace App\Controller\Discovery;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Discovery\Application\ListingQueryParseError;
use App\Discovery\Application\ListingQueryParser;
use App\Discovery\Application\ProductDetailProvider;
use App\Discovery\Application\ProductListingProvider;
use App\Discovery\Application\ProductSearchProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class ProductsController extends AbstractController
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function __construct(
        private readonly ListingQueryParser $queryParser,
        private readonly ProductListingProvider $listingProvider,
        private readonly ProductSearchProvider $searchProvider,
        private readonly ProductDetailProvider $detailProvider,
        private readonly DiscoveryProblemResponseFactory $problems,
    ) {
    }

    #[Route('/api/v1/products', name: 'discovery_products_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $parsed = $this->queryParser->parseForStore($request);
        if ($parsed instanceof ListingQueryParseError) {
            return $this->toProblem($request, $parsed);
        }

        return new JsonResponse($this->listingProvider->list($parsed), Response::HTTP_OK);
    }

    #[Route('/api/v1/search/products', name: 'discovery_products_search', methods: ['GET'])]
    public function search(Request $request): JsonResponse
    {
        $parsed = $this->queryParser->parseForSearch($request);
        if ($parsed instanceof ListingQueryParseError) {
            return $this->toProblem($request, $parsed);
        }

        return new JsonResponse(
            $this->searchProvider->search($parsed['q'], $parsed['criteria']),
            Response::HTTP_OK,
        );
    }

    #[Route('/api/v1/products/{productId}', name: 'discovery_product_get', methods: ['GET'])]
    public function detail(Request $request, string $productId): JsonResponse
    {
        if (!preg_match(self::UUID_V4, $productId)) {
            return $this->problems->invalidUuid($request, 'productId must be a UUID v4.');
        }

        $detail = $this->detailProvider->getDetail(Uuid::fromString($productId));
        if ($detail === null) {
            return $this->problems->notFound($request);
        }

        return new JsonResponse($detail, Response::HTTP_OK);
    }

    private function toProblem(Request $request, ListingQueryParseError $error): JsonResponse
    {
        return match ($error->kind) {
            ListingQueryParseError::KIND_FILTER => $this->problems->invalidFilter($request, $error->detail),
            ListingQueryParseError::KIND_QUERY => $this->problems->invalidQuery($request, $error->detail),
            ListingQueryParseError::KIND_PAGINATION => $this->problems->invalidPagination($request, $error->detail),
            default => $this->problems->invalidFilter($request, $error->detail),
        };
    }
}