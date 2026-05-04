<?php

declare(strict_types=1);

namespace App\Presenter;

use App\Exception\NotFoundException;
use App\Exception\PricingException;
use App\Repository\CompanyRepositoryInterface;
use App\Repository\ProductRepositoryInterface;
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
 */
final class PricePresenter extends Presenter
{
    public function __construct(
        private readonly PriceCalculatorServiceInterface $priceCalculator,
        private readonly ProductRepositoryInterface $productRepo,
        private readonly CompanyRepositoryInterface $companyRepo,
    ) {
        parent::__construct();
    }

    /**
     * @throws \Nette\Application\AbortException
     */
    public function actionCalculate(int $productId, int $companyId): void
    {
        try {
            $product = $this->productRepo->getById($productId);
            $company = $this->companyRepo->getById($companyId);

            $result = $this->priceCalculator->calculate($product, $company);

            $this->sendJson([
                'original_price'   => $result->getOriginalPrice(),
                'final_price'      => $result->getFinalPrice(),
                'discount_percent' => $result->getDiscountPercent(),
                'discount_amount'  => $result->getDiscountAmount(),
            ]);
        } catch (NotFoundException $e) {
            $this->getHttpResponse()->setCode(IResponse::S404_NotFound);
            $this->sendJson(['error' => $e->getMessage()]);
        } catch (PricingException $e) {
            $this->getHttpResponse()->setCode(IResponse::S422_UnprocessableEntity);
            $this->sendJson(['error' => $e->getMessage()]);
        }
    }
}
