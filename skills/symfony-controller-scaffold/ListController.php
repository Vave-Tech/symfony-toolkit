<?php

/**
 * Minimal JSON API stub — list on the collection path (GET), so __invoke takes
 * no Request parameter. Copy into src/Controller/<Domain>/<Subdomain>/ and
 * rename Product; handler and DTOs live in their own files (SKILL.md step 5).
 */

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\QueryHandler\ListHandler;
use App\Dto\Product\List\ResponseDto;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product',
    name: self::ROUTE,
    methods: [Request::METHOD_GET],
)]
final class ListController extends AbstractController
{
    public const string ROUTE = 'product:administration:list';

    public function __construct(
        private readonly ListHandler $listHandler,
    ) {}

    public function __invoke(): Response
    {
        return $this->json(new ResponseDto($this->listHandler->__invoke()));
    }
}
