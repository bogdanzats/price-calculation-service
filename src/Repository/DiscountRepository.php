<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Company;
use App\Entity\Product;
use Nette\Database\Explorer;

/**
 * Retrieves company-specific discounts from the `company_discounts` table.
 *
 * Expected table schema:
 *
 *   CREATE TABLE company_discounts (
 *       id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 *       product_id    INT UNSIGNED NOT NULL,
 *       company_id    INT UNSIGNED NOT NULL,
 *       discount_percent DECIMAL(5,2) NOT NULL COMMENT '0–100',
 *       valid_from    DATE NULL,
 *       valid_to      DATE NULL,
 *       INDEX idx_product_company (product_id, company_id)
 *   );
 */
final class DiscountRepository implements DiscountRepositoryInterface
{
    private const TABLE = 'company_discounts';

    public function __construct(
        private readonly Explorer $database,
    ) {
    }

    public function findBestDiscountPercent(Product $product, Company $company): ?float
    {
        $today = (new \DateTimeImmutable())->format('Y-m-d');

        /** @var \Nette\Database\Row|null $row */
        $row = $this->database
            ->table(self::TABLE)
            ->select('MAX(discount_percent) AS best_discount')
            ->where('product_id', $product->getId())
            ->where('company_id', $company->getId())
            ->where('(valid_from IS NULL OR valid_from <= ?)', $today)
            ->where('(valid_to IS NULL OR valid_to >= ?)', $today)
            ->fetch();

        if ($row === null || $row['best_discount'] === null) {
            return null;
        }

        return (float) $row['best_discount'];
    }
}
