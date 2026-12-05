<?php

/**
 * Minimal JSON API stub — update one resource (PATCH): route parameter first,
 * request DTO last. Copy into src/Controller/<Domain>/<Subdomain>/ and rename
 * Product; handler and DTOs live in their own files (SKILL.md step 5).
 */

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\CommandHandler\UpdateHandler;
use App\Dto\Product\Update\RequestDto;
use App\Dto\Product\Update\ResponseDto;
use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product/{product}',
    name: self::ROUTE,
    methods: [Request::METHOD_PATCH],
)]
final class UpdateController extends AbstractController
{
    public const string ROUTE = 'product:administration:update';

    public function __construct(
        private readonly UpdateHandler $updateHandler,
    ) {}

    public function __invoke(
        Product $product,
        #[MapRequestPayload]
        RequestDto $requestDto,
    ): Response {
        $updatedProduct = $this->updateHandler->__invoke($product, $requestDto);

        return $this->json(new ResponseDto($updatedProduct));
    }
}
