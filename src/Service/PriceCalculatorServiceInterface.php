<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Company;
use App\Entity\Product;
use App\ValueObject\PriceResult;

interface PriceCalculatorServiceInterface
{
    public function calculate(Product $product, Company $company): PriceResult;
}
