<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Company;
use App\Entity\Product;
use App\Exception\InvalidDiscountException;
use App\Repository\CachedDiscountRepository;
use App\Repository\DiscountRepositoryInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

#[CoversClass(CachedDiscountRepository::class)]
final class CachedDiscountRepositoryTest extends TestCase
{
    private DiscountRepositoryInterface&MockObject $inner;
    private CacheItemPoolInterface&MockObject      $pool;
    private CacheItemInterface&MockObject          $item;

    private Product $product;
    private Company $company;

    private CachedDiscountRepository $repo;

    protected function setUp(): void
    {
        $this->inner   = $this->createMock(DiscountRepositoryInterface::class);
        $this->pool    = $this->createMock(CacheItemPoolInterface::class);
        $this->item    = $this->createMock(CacheItemInterface::class);

        $this->product = new Product(id: 1, name: 'Widget', basePrice: 100.0);
        $this->company = new Company(id: 42, name: 'Acme', registrationNumber: 'CZ001');

        $this->repo = new CachedDiscountRepository($this->inner, $this->pool, ttlSeconds: 300);

        // Default: pool always returns $this->item for any key
        $this->pool->method('getItem')->willReturn($this->item);
    }

    // -------------------------------------------------------------------------
    // Cache hit — inner repository must NOT be called
    // -------------------------------------------------------------------------

    #[Test]
    public function returnsCachedValueWithoutCallingInnerRepository(): void
    {
        $this->item->method('isHit')->willReturn(true);
        $this->item->method('get')->willReturn(20.0);

        $this->inner->expects(self::never())->method('findBestDiscountPercent');

        $result = $this->repo->findBestDiscountPercent($this->product, $this->company);

        self::assertSame(20.0, $result);
    }

    // -------------------------------------------------------------------------
    // Cache miss — delegates to inner and stores result
    // -------------------------------------------------------------------------

    #[Test]
    public function callsInnerRepositoryOnCacheMiss(): void
    {
        $this->item->method('isHit')->willReturn(false);

        $this->inner
            ->expects(self::once())
            ->method('findBestDiscountPercent')
            ->willReturn(15.0);

        $this->item->expects(self::once())->method('set')->with(15.0);
        $this->item->expects(self::once())->method('expiresAfter')->with(300);
        $this->pool->expects(self::once())->method('save')->with($this->item);

        $result = $this->repo->findBestDiscountPercent($this->product, $this->company);

        self::assertSame(15.0, $result);
    }

    #[Test]
    public function storesNullInCacheWhenNoDiscountFound(): void
    {
        $this->item->method('isHit')->willReturn(false);
        $this->inner->method('findBestDiscountPercent')->willReturn(null);

        $this->item->expects(self::once())->method('set')->with(null);

        $result = $this->repo->findBestDiscountPercent($this->product, $this->company);

        self::assertNull($result);
    }

    // -------------------------------------------------------------------------
    // Guard: invalid discount from inner repository
    // -------------------------------------------------------------------------

    #[Test]
    public function throwsInvalidDiscountExceptionForNegativeDiscount(): void
    {
        $this->item->method('isHit')->willReturn(false);
        $this->inner->method('findBestDiscountPercent')->willReturn(-5.0);

        $this->expectException(InvalidDiscountException::class);

        $this->repo->findBestDiscountPercent($this->product, $this->company);
    }

    #[Test]
    public function throwsInvalidDiscountExceptionForDiscountAbove100(): void
    {
        $this->item->method('isHit')->willReturn(false);
        $this->inner->method('findBestDiscountPercent')->willReturn(101.0);

        $this->expectException(InvalidDiscountException::class);

        $this->repo->findBestDiscountPercent($this->product, $this->company);
    }

    // -------------------------------------------------------------------------
    // Cache key format
    // -------------------------------------------------------------------------

    #[Test]
    public function usesCorrectCacheKeyFormat(): void
    {
        $this->item->method('isHit')->willReturn(true);
        $this->item->method('get')->willReturn(null);

        $this->pool
            ->expects(self::once())
            ->method('getItem')
            ->with('discount.1.42')        // KEY_PREFIX.productId.companyId
            ->willReturn($this->item);

        $this->repo->findBestDiscountPercent($this->product, $this->company);
    }
}
