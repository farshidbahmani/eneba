<?php

declare(strict_types=1);

namespace App\Order\Application;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class OrderProblemResponseFactory
{
    public function __construct(
        private readonly string $canonicalAppUrl,
    ) {
    }

    public function buyerRequired(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/identity/auth-failed',
            'Authentication required',
            'Sign in to continue.',
            Response::HTTP_UNAUTHORIZED,
        );
    }

    /**
     * @param list<array<string, mixed>> $conflicts
     */
    public function reviewDrift(Request $request, string $detail, array $conflicts = []): JsonResponse
    {
        $body = $this->problemBody(
            $request,
            '/problems/order/review-drift',
            'Checkout conflict',
            $detail,
            Response::HTTP_CONFLICT,
        );
        if ($conflicts !== []) {
            $body['checkoutConflicts'] = $conflicts;
        }

        return new JsonResponse($body, Response::HTTP_CONFLICT, ['Content-Type' => 'application/problem+json']);
    }

    public function reviewConsumed(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/order/review-consumed',
            'Checkout review consumed',
            'Start a new checkout review.',
            Response::HTTP_CONFLICT,
        );
    }

    public function pendingPaymentOrder(Request $request, ?string $pendingOrderId = null): JsonResponse
    {
        $body = $this->problemBody(
            $request,
            '/problems/order/pending-payment',
            'Pending payment order exists',
            'Complete or cancel your pending order before starting a new checkout.',
            Response::HTTP_CONFLICT,
        );
        if ($pendingOrderId !== null && $pendingOrderId !== '') {
            $body['pendingOrderId'] = $pendingOrderId;
        }

        return new JsonResponse($body, Response::HTTP_CONFLICT, ['Content-Type' => 'application/problem+json']);
    }

    public function orderCancellationNotAllowed(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/order/cancellation-not-allowed',
            'Order cannot be cancelled',
            $detail,
            Response::HTTP_CONFLICT,
        );
    }

    public function paymentNotAllowed(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/payment/not-payable',
            'Order not payable',
            $detail,
            Response::HTTP_CONFLICT,
        );
    }

    public function paymentNotVerified(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/payment/not-verified',
            'Payment not verified',
            'Stripe has not reported this checkout as paid yet. If you completed payment, wait a moment or ensure webhooks reach the backend.',
            Response::HTTP_CONFLICT,
        );
    }

    public function checkoutSessionMismatch(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/payment/session-mismatch',
            'Checkout session mismatch',
            $detail,
            Response::HTTP_CONFLICT,
        );
    }

    public function stripeNotConfigured(Request $request): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/payment/stripe-not-configured',
            'Stripe not configured',
            'Payments are unavailable: set STRIPE_SECRET_KEY (sk_test_…) in backend/.env.local and restart the API.',
            Response::HTTP_SERVICE_UNAVAILABLE,
        );
    }

    public function stripeCheckoutUnavailable(Request $request, string $detail): JsonResponse
    {
        return $this->problem(
            $request,
            '/problems/payment/checkout-unavailable',
            'Stripe checkout unavailable',
            $detail,
            Response::HTTP_BAD_GATEWAY,
        );
    }

    private function problem(
        Request $request,
        string $relativeType,
        string $title,
        string $detail,
        int $status,
    ): JsonResponse {
        return new JsonResponse(
            $this->problemBody($request, $relativeType, $title, $detail, $status),
            $status,
            ['Content-Type' => 'application/problem+json'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function problemBody(
        Request $request,
        string $relativeType,
        string $title,
        string $detail,
        int $status,
    ): array {
        $base = rtrim($this->canonicalAppUrl, '/');

        return [
            'type' => $base.$relativeType,
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
            'instance' => $base.$request->getRequestUri(),
        ];
    }
}