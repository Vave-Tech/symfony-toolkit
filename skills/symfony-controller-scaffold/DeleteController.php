<?php

/**
 * Minimal JSON API stub — delete one resource (DELETE, never GET) and answer
 * 204 with no body. Copy into src/Controller/<Domain>/<Subdomain>/ and rename
 * Product; handler lives in its own file (SKILL.md step 5).
 */

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\CommandHandler\DeleteHandler;
use App\Entity\Product;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product/{product}',
    name: self::ROUTE,
    methods: [Request::METHOD_DELETE],
)]
final class DeleteController extends AbstractController
{
    public const string ROUTE = 'product:administration:delete';

    public function __construct(
        private readonly DeleteHandler $deleteHandler,
    ) {}

    public function __invoke(Product $product): Response
    {
        $this->deleteHandler->__invoke($product);

        return $this->json(null, status: Response::HTTP_NO_CONTENT);
    }
}
