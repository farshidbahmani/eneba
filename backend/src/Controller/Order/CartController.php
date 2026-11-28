<?php

declare(strict_types=1);

namespace App\Controller\Order;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Identity\Application\CsrfGuard;
use App\Order\Application\CartService;
use App\Order\Application\CartValidationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class CartController extends AbstractController
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CsrfGuard $csrf,
        private readonly DiscoveryProblemResponseFactory $problems,
    ) {
    }

    #[Route('/api/v1/cart', name: 'order_cart_get', methods: ['GET'])]
    public function get(): JsonResponse
    {
        return new JsonResponse($this->cart->getCurrent());
    }

    #[Route('/api/v1/cart/lines', name: 'order_cart_lines_create', methods: ['POST'])]
    public function addLine(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $data = json_decode($request->getContent() ?: '{}', true);
        if (!\is_array($data) || !isset($data['offerId'], $data['quantity'])) {
            return $this->problems->validation($request, 'Invalid cart line payload.');
        }

        try {
            $payload = $this->cart->addLine(
                $this->parseOfferId((string) $data['offerId'], $request),
                (int) $data['quantity'],
            );
        } catch (CartValidationException $e) {
            if ($e->getMessage() === 'invalid') {
                return $this->problems->invalidUuid($request, 'offerId must be a valid UUID.');
            }

            return $this->problems->validation($request, $e->getMessage());
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/cart/lines/{offerId}', name: 'order_cart_line_update', methods: ['PATCH'])]
    public function updateLine(Request $request, string $offerId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        $data = json_decode($request->getContent() ?: '{}', true);
        if (!\is_array($data) || !isset($data['quantity'])) {
            return $this->problems->validation($request, 'Invalid quantity.');
        }

        try {
            $id = $this->parseOfferId($offerId, $request);
            $payload = $this->cart->updateLine($id, (int) $data['quantity']);
        } catch (CartValidationException $e) {
            if ($e->getMessage() === 'invalid') {
                return $this->problems->invalidUuid($request, 'offerId must be a valid UUID.');
            }
            if (str_contains($e->getMessage(), 'not found')) {
                return $this->problems->notFound($request);
            }

            return $this->problems->validation($request, $e->getMessage());
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/cart/lines/{offerId}', name: 'order_cart_line_delete', methods: ['DELETE'])]
    public function deleteLine(Request $request, string $offerId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        try {
            $payload = $this->cart->removeLine($this->parseOfferId($offerId, $request));
        } catch (CartValidationException $e) {
            if ($e->getMessage() === 'invalid') {
                return $this->problems->invalidUuid($request, 'offerId must be a valid UUID.');
            }

            return $this->problems->notFound($request);
        }

        return new JsonResponse($payload);
    }

    private function parseOfferId(string $offerId, Request $request): Uuid
    {
        if (!Uuid::isValid($offerId)) {
            throw new CartValidationException('invalid');
        }

        return Uuid::fromString($offerId);
    }
}