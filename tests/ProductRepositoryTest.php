<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Product;
use App\Exception\NotFoundException;
use App\Repository\ProductRepository;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProductRepository::class)]
final class ProductRepositoryTest extends TestCase
{
    private Explorer&MockObject   $database;
    private Selection&MockObject  $selection;
    private ProductRepository     $repo;

    protected function setUp(): void
    {
        $this->database  = $this->createMock(Explorer::class);
        $this->selection = $this->createMock(Selection::class);

        $this->selection->method('where')->willReturn($this->selection);
        $this->database->method('table')->willReturn($this->selection);

        $this->repo = new ProductRepository($this->database);
    }

    #[Test]
    public function returnsProductWhenFound(): void
    {
        $row = $this->createMock(ActiveRow::class);
        $row->method('offsetGet')->willReturnMap([
            ['id',         1],
            ['name',       'Product A'],
            ['base_price', 100.0],
        ]);

        $this->selection->method('fetch')->willReturn($row);

        $product = $this->repo->getById(1);

        self::assertInstanceOf(Product::class, $product);
        self::assertSame(1,           $product->getId());
        self::assertSame('Product A', $product->getName());
        self::assertSame(100.0,       $product->getBasePrice());
    }

    #[Test]
    public function throwsNotFoundExceptionWhenProductDoesNotExist(): void
    {
        $this->selection->method('fetch')->willReturn(null);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Product with id=99 not found.');

        $this->repo->getById(99);
    }

    #[Test]
    public function queriesCorrectTable(): void
    {
        $this->database
            ->expects(self::once())
            ->method('table')
            ->with('products')
            ->willReturn($this->selection);

        $this->selection->method('fetch')->willReturn(null);

        try {
            $this->repo->getById(1);
        } catch (NotFoundException) {}
    }
}
