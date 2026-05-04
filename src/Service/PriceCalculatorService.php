<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Company;
use App\Entity\Product;
use App\Repository\DiscountRepositoryInterface;
use App\ValueObject\PriceResult;

/**
 * Calculates the final price for a product sold to a specific company.
 *
 * The service fetches the best available discount from the repository and
 * applies it to the product's base price, returning a rich {@see PriceResult}
 * value object that exposes both the original and discounted amounts.
 *
 * Usage:
 *   $result = $priceCalculator->calculate($product, $company);
 *   echo $result->getFinalPrice(); // e.g. 85.00 for 15 % off 100.00
 */
final class PriceCalculatorService implements PriceCalculatorServiceInterface
{
    /**
     * Number of decimal places used when rounding the final price.
     */
    private const PRICE_PRECISION = 2;

    public function __construct(
        private readonly DiscountRepositoryInterface $discountRepository,
    ) {
    }

    /**
     * Calculates and returns the price result for the given product / company pair.
     *
     * @param Product $product  The product whose base price is used as a starting point
     * @param Company $company  The company for which company-specific discounts are looked up
     *
     * @return PriceResult Immutable value object with original price, discount, and final price
     */
    public function calculate(Product $product, Company $company): PriceResult
    {
        $basePrice = $product->getBasePrice();

        $discountPercent = $this->discountRepository->findBestDiscountPercent($product, $company)
            ?? 0.0;

        $finalPrice = $this->applyDiscount($basePrice, $discountPercent);

        return new PriceResult(
            originalPrice: $basePrice,
            finalPrice: $finalPrice,
            discountPercent: $discountPercent,
        );
    }

    /**
     * Applies a percentage discount to a price and rounds to {@see PRICE_PRECISION} decimals.
     *
     * @param float $price           Base price (>= 0)
     * @param float $discountPercent Discount in percent (0–100)
     *
     * @return float Final price after discount
     */
    private function applyDiscount(float $price, float $discountPercent): float
    {
        if ($discountPercent <= 0.0) {
            return $price;
        }

        $multiplier = 1.0 - ($discountPercent / 100.0);

        return round($price * $multiplier, self::PRICE_PRECISION);
    }
}
