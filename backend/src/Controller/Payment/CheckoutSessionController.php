<?php

declare(strict_types=1);

namespace App\Controller\Payment;

use App\Discovery\Application\DiscoveryProblemResponseFactory;
use App\Identity\Application\CsrfGuard;
use App\Order\Application\CheckoutAuthException;
use App\Order\Application\OrderNotFoundException;
use App\Order\Application\OrderProblemResponseFactory;
use App\Payment\Application\CheckoutSessionConfirmationService;
use App\Payment\Application\CheckoutSessionMismatchException;
use App\Payment\Application\CheckoutSessionService;
use App\Payment\Application\PaymentNotAllowedException;
use App\Payment\Application\PaymentNotVerifiedException;
use App\Payment\Application\StripeInvalidCheckoutUrlException;
use App\Payment\Application\StripeNotConfiguredException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

final class CheckoutSessionController extends AbstractController
{
    private const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public function __construct(
        private readonly CheckoutSessionService $checkoutSessions,
        private readonly CheckoutSessionConfirmationService $confirmations,
        private readonly CsrfGuard $csrf,
        private readonly DiscoveryProblemResponseFactory $problems,
        private readonly OrderProblemResponseFactory $orderProblems,
    ) {
    }

    #[Route('/api/v1/orders/{orderId}/checkout-sessions', name: 'payment_checkout_sessions_create', methods: ['POST'])]
    public function create(Request $request, string $orderId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        if (!preg_match(self::UUID_V4, $orderId)) {
            return $this->problems->invalidUuid($request, 'orderId must be a UUID v4.');
        }

        try {
            $payload = $this->checkoutSessions->createForOrder(Uuid::fromString($orderId));
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (OrderNotFoundException) {
            return $this->problems->notFound($request);
        } catch (PaymentNotAllowedException) {
            return $this->orderProblems->paymentNotAllowed($request, 'Order is not payable.');
        } catch (StripeNotConfiguredException) {
            return $this->orderProblems->stripeNotConfigured($request);
        } catch (StripeInvalidCheckoutUrlException $e) {
            return $this->orderProblems->stripeCheckoutUnavailable($request, $e->getMessage());
        } catch (ApiErrorException $e) {
            return $this->orderProblems->stripeCheckoutUnavailable($request, 'Stripe API error: '.$e->getMessage());
        }

        return new JsonResponse($payload);
    }

    #[Route('/api/v1/orders/{orderId}/checkout-sessions/confirm', name: 'payment_checkout_sessions_confirm', methods: ['POST'])]
    public function confirm(Request $request, string $orderId): JsonResponse
    {
        if (!$this->csrf->isValid($request)) {
            return $this->problems->csrfInvalid($request);
        }

        if (!preg_match(self::UUID_V4, $orderId)) {
            return $this->problems->invalidUuid($request, 'orderId must be a UUID v4.');
        }

        /** @var array<string, mixed>|null $body */
        $body = json_decode($request->getContent(), true);
        if (!\is_array($body)) {
            return $this->problems->validation($request, 'Request body must be JSON.');
        }

        $checkoutSessionId = (string) ($body['checkoutSessionId'] ?? '');

        try {
            $payload = $this->confirmations->confirm(Uuid::fromString($orderId), $checkoutSessionId);
        } catch (CheckoutAuthException) {
            return $this->orderProblems->buyerRequired($request);
        } catch (OrderNotFoundException) {
            return $this->problems->notFound($request);
        } catch (PaymentNotVerifiedException) {
            return $this->orderProblems->paymentNotVerified($request);
        } catch (CheckoutSessionMismatchException $e) {
            return $this->orderProblems->checkoutSessionMismatch($request, $e->getMessage());
        }

        return new JsonResponse($payload);
    }
}