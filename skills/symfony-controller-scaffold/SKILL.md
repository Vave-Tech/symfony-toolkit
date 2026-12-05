---
name: "symfony-controller-scaffold"
description: "Scaffold Symfony controllers using the invokable-controller convention: class-level #[Route] with name: self::ROUTE, public const string ROUTE, constructor-promoted dependencies, __invoke action, verb-first naming, plus related form/DTO/handler/template scaffolding, API controllers with #[MapRequestPayload] DTOs and #[CurrentUser], and the Doctrine base classes (AbstractEntity, AbstractRepository) that new projects must build on."
version: 6
created: "2026-08-14"
updated: "2026-09-12"
---
## When to Use
Use when adding a new controller, route, or admin/CRUD endpoint to a Symfony project that follows the invokable-controller convention: class-level #[Route(name: self::ROUTE)], a public const string ROUTE constant, constructor-promoted dependencies, and a single __invoke method. Covers index/list, create, and edit controllers with form handling, API (JSON) controllers with #[MapRequestPayload] request DTOs and JsonResponse, and the supporting DTO/form/handler/template pieces. Do not use for EasyAdmin dashboards, message handlers, or projects using action-method controllers.

## Procedure
1. Derive all names before writing code.
- Directory: src/Controller/<Domain>/<Subdomain>/ — the subdirectory disambiguates (e.g. Shop/Product, Shop/Store/Price).
- Class/file name: <Verb><Action>Controller (CreateController, ListController, EditController).
- Route constant: public const string ROUTE = '<entity>:<scope>:<action>' — e.g. product:administration:create, identity:login. Lowercase, colon-separated, hyphens for multi-word actions (identity:generate-otp).
- URL path: /administration/<entity> (index), /create, /edit/{entity}, /delete/{entity}; nest child resources (/administration/shop/{shop}/store/create); public auth routes like /identity/auth/login.
- Methods: [Request::METHOD_GET] for read-only; [Request::METHOD_GET, Request::METHOD_POST] for forms. Always Request::METHOD_* constants, never plain strings.
- Check an existing sibling controller in the same directory first and mirror its exact style (route-name pluralization, path shape).
- Class names never repeat the domain that already lives in the namespace: inside App\Controller\MainMenu\ it is ListController (not ListMainMenuController), the handler is ListHandler, and the DTOs are ListResponseDto / ParentDto — not ListMainMenuResponseDto / MainMenuParentDto.
2. Create the controller file from this GET-only skeleton:

<?php

declare(strict_types=1);

namespace App\Controller\Shop\Product;

use App\Application\Shop\QueryHandler\ListProductHandler;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    '/administration/product/list',
    name: self::ROUTE,
    methods: [Request::METHOD_GET],
)]
final class ListProductController extends AbstractController
{
    public const string ROUTE = 'product:administration:index';

    public function __construct(
        private readonly ListProductHandler $indexProductHandler,
    ) {}

    public function __invoke(): Response
    {
        $productList = $this->indexProductHandler->__invoke();

        return $this->render('Administration/Product/List.html.twig', [
            'product_list' => $productList,
        ]);
    }
}

Rules: declare(strict_types=1); always; class-level #[Route] with each named argument on its own line; final class extending AbstractController; typed constant public const string ROUTE (no $, PHP 8.3+); explicit constructor with promoted private readonly properties and an empty body {} even when empty; __invoke takes NO Request parameter when unneeded; use statements ordered project classes first then Symfony, alphabetical.
3. For form-based create/edit controllers, use this __invoke flow:

public function __invoke(Request $request): Response
{
    $createProduct = new CreateProductDto();
    $form = $this->createForm(CreateProductType::class, $createProduct);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $this->createProductHandler->__invoke($createProduct);

        $this->flashMessage->success('product.create.flash.success');

        return $this->redirectToRoute(ListProductController::ROUTE);
    }

    return $this->render('Administration/Product/Create.html.twig', [
        'form' => $form->createView(),
    ]);
}

Signature rules: route parameters come FIRST in __invoke, Request $request LAST — __invoke(Store $store, Request $request) for entities resolved by value resolver, or __invoke(string $shop, Request $request) when the param is converted via an enum (Shop::from($shop)). Current user: #[CurrentUser] User $currentUser (nullable ?User = null for optional). Throw NotFoundHttpException with a translation key for missing/invalid data; for an invalid form submission render with new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY).
4. For API (JSON) controllers, use #[MapRequestPayload] for the request payload and a response DTO:

public function __invoke(#[MapRequestPayload] CreateProductRequestDto $requestDto): JsonResponse
{
    $createdProduct = $this->createProductHandler->__invoke($requestDto);

    return new JsonResponse(new CreateProductResponseDto($createdProduct));
}

Rules: import MapRequestPayload from Symfony\Component\HttpKernel\Attribute; the request DTO is App\Application\<Domain>\DataTransferObject\<Verb><Entity>RequestDto with #[Assert\...] validator attributes (a failed validation automatically returns 422, no manual checks); secrets (passwords, tokens) get #[\SensitiveParameter] on the promoted constructor parameter; responses are always DTOs — <Verb><Entity>ResponseDto (same DataTransferObject directory), serialized by new JsonResponse($responseDto), never raw arrays; no static factory methods on DTOs — use the constructor directly; the success response carries the resource data (the created/updated entity, or the resource the endpoint is about) — never a status-only DTO like {"status":"ok"}; errors use a dedicated ErrorResponseDto (single error field) with the appropriate HTTP status, not an error field mixed into the success DTO; when the current user is needed, inject #[CurrentUser] User $currentUser (nullable ?User = null for optional) rather than reading it from the token storage; the controller stays a thin renderer — all checks and writes go through the handler.
5. Scaffold the supporting pieces alongside the controller:
- DTO: App\Application\<Domain>\DataTransferObject\<Verb><Entity>Dto — final class, public typed properties, validator attributes (#[Assert\...]) where needed, no static factory methods (constructors only). API controllers use <Verb><Entity>RequestDto (request payload, validator attributes, #[\SensitiveParameter] on secrets), <Verb><Entity>ResponseDto (success response) and a shared ErrorResponseDto (errors) instead of a single DTO.
- Form: App\Representation\<Domain>\Form\<Verb><Entity>Type extends AbstractType — buildForm with labeled fields plus a SubmitType; configureOptions sets 'data_class' => Dto::class.
- Handler: App\Application\<Domain>\CommandHandler (writes) or QueryHandler (reads) — final readonly class with __invoke; the controller calls it as a first-class callable: $this->handler->__invoke(...).
- Flash: inject the project's FlashMessage service (success/info/warning/error) with messages as translation keys (e.g. product.create.flash.success).
- Template: templates/<Scope>/<Entity>/<Action>.html.twig extending the scope base (e.g. Administration/base.html.twig) with title/page_title/content blocks; the controller renders it by relative path ('Administration/Product/Create.html.twig').
- Translations: add the new keys (title, page_title, form labels, flash messages) to the domain's translation file.
- Permissions: if the project centralizes roles (e.g. a FeatureFlag enum with ROLE_-prefixed values), add a case and place #[IsGranted(FeatureFlag::AdminProductCreate->value)] directly below the #[Route] attribute.
6. Cross-reference routes via constants in PHP, literals only in Twig: $this->redirectToRoute(ListProductController::ROUTE, ['shop' => $shop->value]) and $this->urlGenerator->generate(OtherController::ROUTE) — never literal route names in PHP code (this applies to authenticators and services too). In Twig templates use path('product:administration:create', {shop: shop.value}) literals.
7. When scaffolding a brand-new project (via the symfony-scaffold fish function, templates in ~/.config/fish/symfony-scaffold/), the stack also copies two Doctrine base classes that all persistence code must build on — copy them together with the stack files:
- src/Entity/AbstractEntity.php — an empty @internal marker; every entity is final class Xxx extends AbstractEntity.
- src/Repository/AbstractRepository.php — a template-typed ServiceEntityRepository (T of AbstractEntity) with save($entity, bool $flush = false) and remove($entity, bool $flush = false); every repository is final class XxxRepository extends AbstractRepository with /** @extends AbstractRepository<Xxx> */ and parent::__construct($registry, Xxx::class) in its constructor. Use ->save($entity, flush: true) / ->remove($entity, flush: true) instead of raw EntityManager persist/flush.
If an existing project is missing these files, copy them from the template (namespaces App\Entity / App\Repository work as-is with the standard App\ prefix) before writing entities or repositories.
## Pitfalls
- name: self::ROUTE must reference the constant — duplicating the literal route name inside the #[Route] attribute invites drift.
- Route names are globally unique across the app; verify with bin/console debug:router before and after scaffolding.
- Never add action methods (public function index(), public function create()) — this convention is strictly one __invoke per controller; if you need two endpoints, split into two controllers.
- Typed constants have no $ sign: public const string ROUTE = '...'; (PHP 8.3+). On PHP < 8.3 fall back to an untyped constant.
- Do not add a Request parameter to a GET-only __invoke, and do not forget it on form controllers. API controllers with #[MapRequestPayload] also take no Request parameter — the payload resolver handles the body; never manually json_decode the request content.
- List routes use the / path with an :list action name, not /list — mirror existing siblings rather than inventing shapes.
- The file name must match the class name exactly and the namespace must mirror the directory; linters enforce both.
- Keep the class final and the constructor explicit even if empty — strict linters in this convention family (e.g. mago) enforce final classes.
- If the project has a formatter/linter (e.g. mago with mago lint / mago format --check, or PHP-CS-Fixer), run it after scaffolding; CI typically fails on both.
- Do not skip AbstractEntity/AbstractRepository when a project lacks them — entities and repositories written directly against Doctrine without the base classes break the convention family (and the repository save/remove helpers are the expected persistence API).
- Route parameters that are enums: accept string in __invoke and convert with Enum::from($value) inside the method, not in the signature.

## Verification
1. bin/console debug:router shows the new route with the expected path, name, and methods.
2. php -l on the new controller file reports no syntax errors.
3. The project's linter and formatter pass (e.g. `mago analyze`, `mago lint`, `mago format --check`).
4. GET on the new route returns 200 (or a redirect for unauthenticated admin routes); a valid form POST returns 302 to the index route.
5. If a template was added, bin/console lint:twig templates/<new template>.twig passes and the page renders with the form.
6. Every route cross-reference in PHP uses another controller's ROUTE constant (redirectToRoute or urlGenerator->generate), not a literal route name.