<?php

declare(strict_types=1);

namespace App\Payment\Application;

final class TestStripePaymentGateway implements StripePaymentGateway
{
    /**
     * Static so registered sessions survive kernel reboot between functional test requests.
     *
     * @var array<string, array{id: string, payment_status: string, payment_intent: string, metadata: array<string, string>}>
     */
    private static array $registeredSessions = [];

    public function __construct(
        private readonly string $frontendBaseUrl,
    ) {
    }

    public static function resetRegisteredSessionsForTest(): void
    {
        self::$registeredSessions = [];
    }

    public function registerPaidCheckoutSession(
        string $checkoutSessionId,
        string $orderId,
        ?string $paymentIntentId = null,
    ): void {
        if ($paymentIntentId === null || $paymentIntentId === '') {
            $paymentIntentId = 'pi_test_'.bin2hex(random_bytes(8));
        }

        self::$registeredSessions[$checkoutSessionId] = [
            'id' => $checkoutSessionId,
            'payment_status' => 'paid',
            'payment_intent' => $paymentIntentId,
            'metadata' => ['orderId' => $orderId],
        ];
    }

    public function createOrRetrieveCheckoutSession(
        string $checkoutSessionId,
        string $currency,
        array $lineItems,
        array $metadata,
        string $successUrl,
        string $cancelUrl,
    ): array {
        unset($currency, $lineItems, $cancelUrl);

        if ($checkoutSessionId !== '') {
            $orderId = $metadata['orderId'] ?? '';

            return [
                'checkoutSessionId' => $checkoutSessionId,
                'checkoutUrl' => rtrim($this->frontendBaseUrl, '/').'/checkout/success?orderId='.urlencode($orderId)
                    .'&session_id='.urlencode($checkoutSessionId),
            ];
        }

        $id = 'cs_test_'.bin2hex(random_bytes(8));
        $orderId = $metadata['orderId'] ?? '';

        return [
            'checkoutSessionId' => $id,
            'checkoutUrl' => $successUrl !== ''
                ? str_replace('{CHECKOUT_SESSION_ID}', $id, $successUrl)
                : rtrim($this->frontendBaseUrl, '/').'/checkout/success?orderId='.urlencode($orderId)
                    .'&session_id='.urlencode($id),
        ];
    }

    public function retrieveCheckoutSession(string $checkoutSessionId): array
    {
        if (isset(self::$registeredSessions[$checkoutSessionId])) {
            return self::$registeredSessions[$checkoutSessionId];
        }

        return [
            'id' => $checkoutSessionId,
            'payment_status' => 'unpaid',
            'payment_intent' => '',
            'metadata' => [],
        ];
    }
}