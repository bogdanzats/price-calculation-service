<?php

declare(strict_types=1);

namespace App\ValueObject;

/**
 * Immutable value object representing the result of a price calculation.
 */
final class PriceResult
{
    public function __construct(
        private readonly float $originalPrice,
        private readonly float $finalPrice,
        private readonly float $discountPercent,
    ) {
        if ($discountPercent < 0.0 || $discountPercent > 100.0) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Discount percent must be between 0 and 100, got %f.',
                    $discountPercent
                )
            );
        }
    }

    public function getOriginalPrice(): float
    {
        return $this->originalPrice;
    }

    public function getFinalPrice(): float
    {
        return $this->finalPrice;
    }

    public function getDiscountPercent(): float
    {
        return $this->discountPercent;
    }

    public function getDiscountAmount(): float
    {
        return $this->originalPrice - $this->finalPrice;
    }

    public function hasDiscount(): bool
    {
        return $this->discountPercent > 0.0;
    }
}
