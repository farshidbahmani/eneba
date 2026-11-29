<?php

declare(strict_types=1);

namespace App\Controller\Order;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Identity\Application\CsrfGuard;
use App\Order\Application\BuyerOrderCancellationService;
use App\Order\Application\CheckoutAuthException;
use App\Order\Application\OrderCancellationNotAllowedException;
use App\Order\Application\OrderNotFoundException;
use App\Order\Application\OrderProblemResponseFactory;
use App\Order\Application\OrderQueryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class OrdersController extends AbstractController
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function __construct(
        private readonly OrderQueryService $orders,
        private readonly BuyerOrderCancellationService $cancellations,
        private readonly CsrfGuard $csrf,
        private readonly DiscoveryProblemResponseFactory $problems,
        private readonly OrderProblemResponseFactory $orderProblems,
    ) {
    }

    #[Route('/api/v1/orders', name: 'order_orders_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', '20');
        $offset = (int) $request->query->get('offset', '0');
        if ($limit < 1 || $limit > 20 || $offset < 0) {
            return $this->problems->invalidPagination($request, 'Invalid limit or offset.');
        }

        try {
            $payload = $this->orders->listForBuyer($limit, $offset);
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/orders/{orderId}', name: 'order_order_get', methods: ['GET'])]
    public function detail(Request $request, string $orderId): JsonResponse
    {
        if (!preg_match(self::UUID_V4, $orderId)) {
            return $this->problems->invalidUuid($request, 'orderId must be a UUID v4.');
        }

        try {
            $payload = $this->orders->detail(Uuid::fromString($orderId));
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (OrderNotFoundException) {
            return $this->problems->notFound($request);
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/orders/{orderId}/cancel', name: 'order_order_cancel', methods: ['POST'])]
    public function cancel(Request $request, string $orderId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        if (!preg_match(self::UUID_V4, $orderId)) {
            return $this->problems->invalidUuid($request, 'orderId must be a UUID v4.');
        }

        try {
            $payload = $this->cancellations->cancel(Uuid::fromString($orderId));
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (OrderNotFoundException) {
            return $this->problems->notFound($request);
        } catch (OrderCancellationNotAllowedException $e) {
            return $this->orderProblems->orderCancellationNotAllowed($request, $e->getMessage());
        }

        return new JsonResponse($payload);
    }
}