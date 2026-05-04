<?php

declare(strict_types=1);

namespace App\Exception;

final class NotFoundException extends PricingException
{
    public static function company(int $id): self
    {
        return new self(sprintf('Company with id=%d not found.', $id));
    }

    public static function product(int $id): self
    {
        return new self(sprintf('Product with id=%d not found.', $id));
    }
}
