<?php

declare(strict_types=1);

namespace App\Order\Application;

use Marketplace\Persistence\Entity\Order\Cart;

/**
 * Builds purchasable checkout lines from the live cart (effective quantities per ADR-0035).
 */
final class CheckoutCartSnapshotBuilder
{
    public function __construct(
        private readonly CartResponseFactory $cartResponseFactory,
    ) {
    }

    /**
     * @return array{lines: list<array<string, mixed>>, subtotalCents: int, totalCents: int}
     */
    public function build(Cart $cart): array
    {
        $wire = $this->cartResponseFactory->build($cart);
        $checkoutLines = [];

        foreach ($wire['lines'] as $line) {
            $unitPrice = (int) $line['unitPriceCents'];
            $storedQty = (int) $line['quantity'];
            $lineTotal = (int) $line['lineTotalCents'];
            $effectiveQty = $unitPrice > 0 && $lineTotal > 0 ? (int) ($lineTotal / $unitPrice) : 0;
            if ($effectiveQty <= 0) {
                continue;
            }

            $checkoutLines[] = [
                'offerId' => $line['offerId'],
                'productId' => $line['productId'],
                'productTitle' => $line['productTitle'],
                'thumbnailUrl' => $line['thumbnailUrl'],
                'quantity' => $effectiveQty,
                'unitPriceCents' => $unitPrice,
                'lineTotalCents' => $unitPrice * $effectiveQty,
            ];
        }

        $subtotal = array_sum(array_column($checkoutLines, 'lineTotalCents'));

        return [
            'lines' => $checkoutLines,
            'subtotalCents' => $subtotal,
            'totalCents' => $subtotal,
        ];
    }

    /**
     * @param array<string, mixed> $left
     * @param array<string, mixed> $right
     *
     * @return list<array<string, mixed>>
     */
    public function diff(array $left, array $right): array
    {
        $conflicts = [];
        $leftLines = [];
        foreach ($left['lines'] as $line) {
            $leftLines[$line['offerId']] = $line;
        }

        $rightLines = [];
        foreach ($right['lines'] as $line) {
            $rightLines[$line['offerId']] = $line;
        }

        foreach ($leftLines as $offerId => $expected) {
            $actual = $rightLines[$offerId] ?? null;
            if ($actual === null) {
                $conflicts[] = ['offerId' => $offerId, 'field' => 'availability'];

                continue;
            }

            if ($expected['quantity'] !== $actual['quantity']) {
                $conflicts[] = ['offerId' => $offerId, 'field' => 'quantity'];
            }

            if ($expected['unitPriceCents'] !== $actual['unitPriceCents']) {
                $conflicts[] = [
                    'offerId' => $offerId,
                    'field' => 'unitPriceCents',
                    'expectedCents' => $expected['unitPriceCents'],
                    'actualCents' => $actual['unitPriceCents'],
                ];
            }

            if ($expected['lineTotalCents'] !== $actual['lineTotalCents']) {
                $conflicts[] = [
                    'offerId' => $offerId,
                    'field' => 'lineTotalCents',
                    'expectedCents' => $expected['lineTotalCents'],
                    'actualCents' => $actual['lineTotalCents'],
                ];
            }
        }

        foreach ($rightLines as $offerId => $_) {
            if (!isset($leftLines[$offerId])) {
                $conflicts[] = ['offerId' => $offerId, 'field' => 'availability'];
            }
        }

        return $conflicts;
    }

    public function snapshotHash(array $snapshot): string
    {
        $json = json_encode($snapshot['lines'], JSON_THROW_ON_ERROR);

        return hash('sha256', $json);
    }
}