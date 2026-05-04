<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Product;
use App\Exception\NotFoundException;
use Nette\Database\Explorer;

final class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(
        private readonly Explorer $database,
    ) {}

    public function getById(int $id): Product
    {
        $row = $this->database
            ->table('products')
            ->where('id', $id)
            ->fetch();

        if ($row === null) {
            throw NotFoundException::product($id);
        }

        return new Product(
            id:        $row['id'],
            name:      $row['name'],
            basePrice: $row['base_price'],
        );
    }
}
