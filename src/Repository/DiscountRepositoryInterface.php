<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use App\Entity\Product;

interface DiscountRepositoryInterface
{
    /**
     * Finds the best (highest) discount percentage available
     * for a specific company and product combination.
     *
     * Returns null when no discount exists for the given pair.
     *
     * @param Product $product  The product to look up discounts for
     * @param Company $company  The company to look up discounts for
     *
     * @return float|null Discount percentage (0–100), or null if none found
     */
    public function findBestDiscountPercent(Product $product, Company $company): ?float;
}
