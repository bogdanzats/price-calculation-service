<?php

declare(strict_types=1);

namespace App\Exception;

/**
 * Base exception for all pricing-domain errors.
 * Allows callers to catch the entire domain with a single catch block.
 */
class PricingException extends \RuntimeException
{

}