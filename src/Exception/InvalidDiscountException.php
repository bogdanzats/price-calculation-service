<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Thrown when the repository returns a discount value outside the 0–100 range.
 */
final class InvalidDiscountException extends PricingException
{
    public static function outOfRange(float $value, int $productId, int $companyId): self
    {
        return new self(
            sprintf(
                'Discount value %.2f%% is out of range [0, 100] '
                . '(product_id=%d, company_id=%d).',
                $value,
                $productId,
                $companyId,
            )
        );
    }
}
