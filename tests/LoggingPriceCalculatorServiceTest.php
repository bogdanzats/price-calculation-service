<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Company;
use App\Entity\Product;
use App\Exception\PricingException;
use App\Service\LoggingPriceCalculatorService;
use App\Service\PriceCalculatorServiceInterface;
use App\ValueObject\PriceResult;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

#[CoversClass(LoggingPriceCalculatorService::class)]
final class LoggingPriceCalculatorServiceTest extends TestCase
{
    private PriceCalculatorServiceInterface&MockObject $inner;
    private LoggerInterface&MockObject                 $logger;
    private LoggingPriceCalculatorService              $service;

    private Product $product;
    private Company $company;

    protected function setUp(): void
    {
        $this->inner   = $this->createMock(PriceCalculatorServiceInterface::class);
        $this->logger  = $this->createMock(LoggerInterface::class);
        $this->service = new LoggingPriceCalculatorService($this->inner, $this->logger);

        $this->product = new Product(id: 3, name: 'Gadget', basePrice: 200.0);
        $this->company = new Company(id: 7, name: 'Beta Ltd', registrationNumber: 'CZ007');
    }

    // -------------------------------------------------------------------------
    // Happy path
    // -------------------------------------------------------------------------

    #[Test]
    public function delegatesCalculateToInnerService(): void
    {
        $expected = new PriceResult(200.0, 170.0, 15.0);

        $this->inner
            ->expects(self::once())
            ->method('calculate')
            ->with($this->product, $this->company)
            ->willReturn($expected);

        $result = $this->service->calculate($this->product, $this->company);

        self::assertSame($expected, $result);
    }

    #[Test]
    public function logsAtDebugLevelOnSuccess(): void
    {
        $this->inner
            ->method('calculate')
            ->willReturn(new PriceResult(200.0, 170.0, 15.0));

        $this->logger
            ->expects(self::once())
            ->method('debug')
            ->with(
                'Price calculated.',
                self::arrayHasKey('final_price'),
            );

        $this->service->calculate($this->product, $this->company);
    }

    // -------------------------------------------------------------------------
    // Error path
    // -------------------------------------------------------------------------

    #[Test]
    public function logsAtErrorLevelAndRethrowsOnException(): void
    {
        $exception = new PricingException('Something went wrong');

        $this->inner
            ->method('calculate')
            ->willThrowException($exception);

        $this->logger
            ->expects(self::once())
            ->method('error')
            ->with(
                'Price calculation failed.',
                self::arrayHasKey('exception'),
            );

        $this->expectException(PricingException::class);
        $this->expectExceptionMessage('Something went wrong');

        $this->service->calculate($this->product, $this->company);
    }

    #[Test]
    public function doesNotSwallowUnexpectedExceptions(): void
    {
        $this->inner
            ->method('calculate')
            ->willThrowException(new \RuntimeException('DB error'));

        $this->logger->expects(self::once())->method('error');

        $this->expectException(\RuntimeException::class);

        $this->service->calculate($this->product, $this->company);
    }
}
