<?php

/**
 * Minimal JSON API stub — one resource (GET), resolved by the value resolver.
 * Copy into src/Controller/<Domain>/<Subdomain>/ and rename Product; handler
 * and DTOs live in their own files (SKILL.md step 5).
 */

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\QueryHandler\DetailHandler;
use App\Dto\Product\Detail\ResponseDto;
use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product/{product}',
    name: self::ROUTE,
    methods: [Request::METHOD_GET],
)]
final class DetailController extends AbstractController
{
    public const string ROUTE = 'product:administration:detail';

    public function __construct(
        private readonly DetailHandler $detailHandler,
    ) {}

    public function __invoke(Product $product): Response
    {
        $productData = $this->detailHandler->__invoke($product);

        return $this->json(new ResponseDto($productData));
    }
}
