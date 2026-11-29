<?php

declare(strict_types=1);

namespace App\Controller\Order;

use App\Order\Application\CheckoutAuthException;
use App\Order\Application\OrderProblemResponseFactory;
use App\Order\Application\PendingCheckoutService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PendingCheckoutController extends AbstractController
{
    public function __construct(
        private readonly PendingCheckoutService $pending,
        private readonly OrderProblemResponseFactory $orderProblems,
    ) {
    }

    #[Route('/api/v1/checkout/pending-order', name: 'order_checkout_pending_get', methods: ['GET'])]
    public function get(Request $request): JsonResponse
    {
        try {
            $payload = $this->pending->currentPendingCheckout();
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        }

        if ($payload === null) {
            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        return new JsonResponse($payload);
    }
}