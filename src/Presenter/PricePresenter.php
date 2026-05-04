<?php

declare(strict_types=1);

namespace App\Presenter;

use App\Entity\Company;
use App\Entity\Product;
use App\Exception\PricingException;
use App\Service\PriceCalculatorServiceInterface;
use Nette\Application\UI\Presenter;
use Nette\Http\IResponse;

/**
 * REST-style Presenter exposing price calculation via HTTP.
 *
 * Route example (router.php):
 *   $router->addRoute('api/v1/price/<productId \d+>/<companyId \d+>', 'Api:Price:calculate');
 *
 * GET /api/v1/price/5/42
 * → 200 JSON { "original_price": 100.0, "final_price": 85.0, "discount_percent": 15.0 }
 *
 * NOTE: In a full project the entities would be loaded via repositories;
 *       here we use a stub factory to keep the Presenter focused on HTTP concerns.
 */
final class PricePresenter extends Presenter
{
    public function __construct(
        private readonly PriceCalculatorServiceInterface $priceCalculator,
    ) {
        parent::__construct();
    }

    /**
     * @throws \Nette\Application\AbortException
     */
    public function actionCalculate(int $productId, int $companyId): void
    {
        try {
            // In production: load Product/Company from their own repositories.
            $product = $this->loadProduct($productId);
            $company = $this->loadCompany($companyId);

            $result = $this->priceCalculator->calculate($product, $company);

            $this->sendJson([
                'original_price'   => $result->getOriginalPrice(),
                'final_price'      => $result->getFinalPrice(),
                'discount_percent' => $result->getDiscountPercent(),
                'discount_amount'  => $result->getDiscountAmount(),
            ]);
        } catch (PricingException $e) {
            $this->getHttpResponse()->setCode(IResponse::S422_UnprocessableEntity);
            $this->sendJson(['error' => $e->getMessage()]);
        }
    }

    // -------------------------------------------------------------------------
    // Stub loaders — replace with real repositories in production
    // -------------------------------------------------------------------------

    private function loadProduct(int $id): Product
    {
        // TODO: inject ProductRepositoryInterface and call ->getById($id)
        return new Product(id: $id, name: 'Product #' . $id, basePrice: 100.0);
    }

    private function loadCompany(int $id): Company
    {
        // TODO: inject CompanyRepositoryInterface and call ->getById($id)
        return new Company(id: $id, name: 'Company #' . $id, registrationNumber: 'XX' . $id);
    }
}
