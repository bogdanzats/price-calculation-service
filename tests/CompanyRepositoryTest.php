<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Company;
use App\Exception\NotFoundException;
use App\Repository\CompanyRepository;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Database\Table\Selection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[CoversClass(CompanyRepository::class)]
final class CompanyRepositoryTest extends TestCase
{
    private Explorer&MockObject   $database;
    private Selection&MockObject  $selection;
    private CompanyRepository     $repo;

    protected function setUp(): void
    {
        $this->database  = $this->createMock(Explorer::class);
        $this->selection = $this->createMock(Selection::class);

        $this->selection->method('where')->willReturn($this->selection);
        $this->database->method('table')->willReturn($this->selection);

        $this->repo = new CompanyRepository($this->database);
    }

    #[Test]
    public function returnsCompanyWhenFound(): void
    {
        $row = $this->createMock(ActiveRow::class);
        $row->method('offsetGet')->willReturnMap([
            ['id',                  42],
            ['name',                'Acme Corp'],
            ['registration_number', 'ACME-001'],
        ]);

        $this->selection->method('fetch')->willReturn($row);

        $company = $this->repo->getById(42);

        self::assertInstanceOf(Company::class, $company);
        self::assertSame(42,         $company->getId());
        self::assertSame('Acme Corp', $company->getName());
        self::assertSame('ACME-001', $company->getRegistrationNumber());
    }

    #[Test]
    public function throwsNotFoundExceptionWhenCompanyDoesNotExist(): void
    {
        $this->selection->method('fetch')->willReturn(null);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Company with id=99 not found.');

        $this->repo->getById(99);
    }

    #[Test]
    public function queriesCorrectTable(): void
    {
        $this->database
            ->expects(self::once())
            ->method('table')
            ->with('companies')
            ->willReturn($this->selection);

        $this->selection->method('fetch')->willReturn(null);

        try {
            $this->repo->getById(1);
        } catch (NotFoundException) {}
    }
}
