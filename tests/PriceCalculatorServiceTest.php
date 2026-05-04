<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Company;
use App\Entity\Product;
use App\Repository\DiscountRepositoryInterface;
use App\Service\PriceCalculatorService;
use App\ValueObject\PriceResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(PriceCalculatorService::class)]
final class PriceCalculatorServiceTest extends TestCase
{
    private DiscountRepositoryInterface&MockObject $discountRepository;
    private PriceCalculatorService $service;

    // -------------------------------------------------------------------------
    // Fixtures
    // -------------------------------------------------------------------------

    private Product $product;
    private Company $company;

    protected function setUp(): void
    {
        $this->discountRepository = $this->createMock(DiscountRepositoryInterface::class);
        $this->service            = new PriceCalculatorService($this->discountRepository);

        $this->product = new Product(id: 1, name: 'Test Widget', basePrice: 100.00);
        $this->company = new Company(id: 42, name: 'Acme Corp', registrationNumber: 'CZ12345678');
    }

    // -------------------------------------------------------------------------
    // Tests: return type
    // -------------------------------------------------------------------------

    #[Test]
    public function calculateReturnsPriceResult(): void
    {
        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn(null);

        $result = $this->service->calculate($this->product, $this->company);

        self::assertInstanceOf(PriceResult::class, $result);
    }

    // -------------------------------------------------------------------------
    // Tests: no discount scenario
    // -------------------------------------------------------------------------

    #[Test]
    public function calculateReturnsBasePriceWhenNoDiscountExists(): void
    {
        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn(null);

        $result = $this->service->calculate($this->product, $this->company);

        self::assertSame(100.00, $result->getFinalPrice());
        self::assertSame(0.0, $result->getDiscountPercent());
        self::assertFalse($result->hasDiscount());
    }

    #[Test]
    public function calculateReturnsBasePriceWhenDiscountIsZero(): void
    {
        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn(0.0);

        $result = $this->service->calculate($this->product, $this->company);

        self::assertSame(100.00, $result->getFinalPrice());
    }

    // -------------------------------------------------------------------------
    // Tests: discount calculation — parametrized
    // -------------------------------------------------------------------------

    /**
     * @return array<string, array{basePrice: float, discount: float, expected: float}>
     */
    public static function discountProvider(): array
    {
        return [
            '10 % off 100'            => ['basePrice' => 100.00, 'discount' => 10.0,  'expected' => 90.00],
            '15 % off 100'            => ['basePrice' => 100.00, 'discount' => 15.0,  'expected' => 85.00],
            '25 % off 200'            => ['basePrice' => 200.00, 'discount' => 25.0,  'expected' => 150.00],
            '33.33 % off 99 rounded'  => ['basePrice' => 99.00,  'discount' => 33.33, 'expected' => 66.00],
            '100 % off (free)'        => ['basePrice' => 100.00, 'discount' => 100.0, 'expected' => 0.00],
            '50 % off 0.01'           => ['basePrice' => 0.01,   'discount' => 50.0,  'expected' => 0.01],
        ];
    }

    #[Test]
    #[DataProvider('discountProvider')]
    public function calculateAppliesDiscountCorrectly(
        float $basePrice,
        float $discount,
        float $expected,
    ): void {
        $product = new Product(id: 1, name: 'Widget', basePrice: $basePrice);

        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn($discount);

        $result = $this->service->calculate($product, $this->company);

        self::assertEqualsWithDelta($expected, $result->getFinalPrice(), 0.005);
        self::assertSame($discount, $result->getDiscountPercent());
        self::assertTrue($result->hasDiscount());
    }

    // -------------------------------------------------------------------------
    // Tests: PriceResult fields integrity
    // -------------------------------------------------------------------------

    #[Test]
    public function calculatePreservesOriginalPriceInResult(): void
    {
        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn(20.0);

        $result = $this->service->calculate($this->product, $this->company);

        self::assertSame(100.00, $result->getOriginalPrice());
        self::assertSame(80.00, $result->getFinalPrice());
        self::assertEqualsWithDelta(20.0, $result->getDiscountAmount(), 0.001);
    }

    // -------------------------------------------------------------------------
    // Tests: repository interaction
    // -------------------------------------------------------------------------

    #[Test]
    public function calculatePassesCorrectProductAndCompanyToRepository(): void
    {
        $this->discountRepository
            ->expects(self::once())
            ->method('findBestDiscountPercent')
            ->with(
                self::identicalTo($this->product),
                self::identicalTo($this->company),
            )
            ->willReturn(null);

        $this->service->calculate($this->product, $this->company);
    }

    #[Test]
    public function calculateQueriesRepositoryExactlyOnce(): void
    {
        $this->discountRepository
            ->expects(self::once())
            ->method('findBestDiscountPercent')
            ->willReturn(10.0);

        $this->service->calculate($this->product, $this->company);
    }

    // -------------------------------------------------------------------------
    // Tests: edge cases — Product entity validation
    // -------------------------------------------------------------------------

    #[Test]
    public function productThrowsOnNegativeBasePrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Product(id: 1, name: 'Bad', basePrice: -1.0);
    }

    #[Test]
    public function calculateWorksWithZeroBasePrice(): void
    {
        $freeProduct = new Product(id: 99, name: 'Free Sample', basePrice: 0.0);

        $this->discountRepository
            ->method('findBestDiscountPercent')
            ->willReturn(50.0);

        $result = $this->service->calculate($freeProduct, $this->company);

        self::assertSame(0.0, $result->getFinalPrice());
    }
}
