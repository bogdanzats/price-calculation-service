<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use App\Entity\Product;
use App\Exception\InvalidDiscountException;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Caching decorator for {@see DiscountRepositoryInterface}.
 *
 * Wraps any concrete repository and caches results in a PSR-6 pool
 * (e.g. Redis, Memcached, or Nette\Caching adapter).
 *
 * Cache key pattern: discount.{productId}.{companyId}
 * Default TTL:       300 seconds (5 minutes)
 *
 * Usage in services.neon:
 *
 *   services:
 *     inner: App\Repository\DiscountRepository
 *     cached:
 *       factory: App\Repository\CachedDiscountRepository(@inner, @cache.pool, 300)
 *     - implement: App\Repository\DiscountRepositoryInterface
 *       factory: @cached
 */
final class CachedDiscountRepository implements DiscountRepositoryInterface
{
    private const KEY_PREFIX = 'discount';

    public function __construct(
        private readonly DiscountRepositoryInterface $inner,
        private readonly CacheItemPoolInterface $cache,
        private readonly int $ttlSeconds = 300,
    ) {
    }

    public function findBestDiscountPercent(Product $product, Company $company): ?float
    {
        $key  = $this->buildKey($product, $company);
        $item = $this->cache->getItem($key);

        if ($item->isHit()) {
            /** @var float|null $cached */
            $cached = $item->get();
            return $cached;
        }

        $discount = $this->inner->findBestDiscountPercent($product, $company);

        $this->guardDiscountRange($discount, $product, $company);

        $item->set($discount);
        $item->expiresAfter($this->ttlSeconds);
        $this->cache->save($item);

        return $discount;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    private function buildKey(Product $product, Company $company): string
    {
        return sprintf(
            '%s.%d.%d',
            self::KEY_PREFIX,
            $product->getId(),
            $company->getId(),
        );
    }

    /**
     * @throws InvalidDiscountException
     */
    private function guardDiscountRange(?float $discount, Product $product, Company $company): void
    {
        if ($discount === null) {
            return;
        }

        if ($discount < 0.0 || $discount > 100.0) {
            throw InvalidDiscountException::outOfRange(
                $discount,
                $product->getId(),
                $company->getId(),
            );
        }
    }
}
