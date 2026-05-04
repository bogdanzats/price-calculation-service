<?php

declare(strict_types=1);

namespace App\Entity;

class Company
{
    public function __construct(
        private readonly int $id,
        private readonly string $name,
        private readonly string $registrationNumber,
    ) {
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getRegistrationNumber(): string
    {
        return $this->registrationNumber;
    }
}
