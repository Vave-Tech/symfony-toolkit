<?php

/**
 * Minimal JSON API stub — create on the collection path (POST), payload bound
 * with #[MapRequestPayload] (no Request parameter). Copy into
 * src/Controller/<Domain>/<Subdomain>/ and rename Product; handler and DTOs
 * live in their own files (SKILL.md step 5).
 */

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\CommandHandler\CreateHandler;
use App\Dto\Product\Create\RequestDto;
use App\Dto\Product\Create\ResponseDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product',
    name: self::ROUTE,
    methods: [Request::METHOD_POST],
)]
final class CreateController extends AbstractController
{
    public const string ROUTE = 'product:administration:create';

    public function __construct(
        private readonly CreateHandler $createHandler,
    ) {}

    public function __invoke(
        #[MapRequestPayload]
        RequestDto $requestDto,
    ): Response {
        $product = $this->createHandler->__invoke($requestDto);

        return $this->json(new ResponseDto($product));
    }
}
