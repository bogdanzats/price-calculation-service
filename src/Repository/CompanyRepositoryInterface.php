<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;

interface CompanyRepositoryInterface
{
    public function getById(int $id): Company;
}
