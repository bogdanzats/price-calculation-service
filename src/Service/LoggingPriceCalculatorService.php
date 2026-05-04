<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Company;
use App\Entity\Product;
use App\ValueObject\PriceResult;
use Psr\Log\LoggerInterface;

/**
 * Decorator that adds structured PSR-3 logging around {@see PriceCalculatorService}.
 *
 * Logs every calculation at DEBUG level and any exception at ERROR level.
 * Wire this as the primary service in production; inject the inner service
 * directly in unit tests to avoid log noise.
 *
 * Nette DI example (services.neon):
 *
 *   services:
 *     - App\Service\PriceCalculatorService
 *     - App\Service\LoggingPriceCalculatorService
 */
final class LoggingPriceCalculatorService implements PriceCalculatorServiceInterface
{
    public function __construct(
        private readonly PriceCalculatorServiceInterface $inner,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function calculate(Product $product, Company $company): PriceResult
    {
        $context = [
            'product_id'   => $product->getId(),
            'product_name' => $product->getName(),
            'company_id'   => $company->getId(),
            'company_name' => $company->getName(),
            'base_price'   => $product->getBasePrice(),
        ];

        try {
            $result = $this->inner->calculate($product, $company);

            $this->logger->debug('Price calculated.', array_merge($context, [
                'discount_percent' => $result->getDiscountPercent(),
                'final_price'      => $result->getFinalPrice(),
            ]));

            return $result;
        } catch (\Throwable $e) {
            $this->logger->error('Price calculation failed.', array_merge($context, [
                'exception' => $e->getMessage(),
            ]));

            throw $e;
        }
    }
}
