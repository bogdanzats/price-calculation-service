<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use App\Exception\NotFoundException;
use Nette\Database\Explorer;

final class CompanyRepository implements CompanyRepositoryInterface
{
    public function __construct(
        private readonly Explorer $database,
    ) {}

    public function getById(int $id): Company
    {
        $row = $this->database
            ->table('companies')
            ->where('id', $id)
            ->fetch();

        if ($row === null) {
            throw NotFoundException::company($id);
        }

        return new Company(
            id:                 $row['id'],
            name:               $row['name'],
            registrationNumber: $row['registration_number'],
        );
    }
}
