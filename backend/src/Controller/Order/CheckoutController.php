<?php

declare(strict_types=1);

namespace App\Controller\Order;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Identity\Application\CsrfGuard;
use App\Order\Application\CartValidationException;
use App\Order\Application\CheckoutAuthException;
use App\Order\Application\CheckoutInventoryException;
use App\Order\Application\CheckoutReviewException;
use App\Order\Application\CheckoutService;
use App\Order\Application\OrderProblemResponseFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class CheckoutController extends AbstractController
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function __construct(
        private readonly CheckoutService $checkout,
        private readonly CsrfGuard $csrf,
        private readonly DiscoveryProblemResponseFactory $problems,
        private readonly OrderProblemResponseFactory $orderProblems,
    ) {
    }

    #[Route('/api/v1/checkout/reviews', name: 'order_checkout_reviews_create', methods: ['POST'])]
    public function createReview(Request $request): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        try {
            $payload = $this->checkout->createReview();
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (CartValidationException $e) {
            return $this->problems->validation($request, $e->getMessage());
        }

        return new JsonResponse($payload, Response::HTTP_CREATED);
    }

    #[Route('/api/v1/checkout/reviews/{reviewId}/commit', name: 'order_checkout_review_commit', methods: ['POST'])]
    public function commitReview(Request $request, string $reviewId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        if (!preg_match(self::UUID_V4, $reviewId)) {
            return $this->problems->invalidUuid($request, 'reviewId must be a UUID v4.');
        }

        try {
            $payload = $this->checkout->commitReview(Uuid::fromString($reviewId));
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (CheckoutReviewException $e) {
            return match ($e->getMessage()) {
                'consumed' => $this->orderProblems->reviewConsumed($request),
                'pending_payment' => $this->orderProblems->pendingPaymentOrder($request, $e->pendingOrderId()),
                'drift' => $this->orderProblems->reviewDrift($request, 'Cart terms changed since review.', $e->conflicts()),
                default => $this->orderProblems->reviewDrift($request, 'Checkout review is missing or expired.'),
            };
        } catch (CheckoutInventoryException $e) {
            return $this->orderProblems->reviewDrift($request, $e->getMessage());
        }

        return new JsonResponse($payload, Response::HTTP_CREATED);
    }
}