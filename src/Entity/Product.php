<?php

declare(strict_types=1);

namespace App\Entity;

class Product
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly float $basePrice,
    ) {
        if ($basePrice < 0.0) {
            throw new \InvalidArgumentException(
                sprintf('Base price must be non-negative, got %f.', $basePrice)
            );
        }
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getBasePrice(): float
    {
        return $this->basePrice;
    }
}
