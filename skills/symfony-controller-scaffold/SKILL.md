---
name: "symfony-controller-scaffold"
description: "Scaffold Symfony controllers using the invokable-controller convention: class-level #[Route] with name: self::ROUTE, public const string ROUTE, constructor-promoted dependencies, __invoke action, verb-first naming, plus related form/DTO/handler/template scaffolding, API controllers with #[MapRequestPayload] DTOs and #[CurrentUser], and the Doctrine base classes (AbstractEntity, AbstractRepository) that new projects must build on."
version: 7
created: "2026-08-14"
updated: "2026-12-05"
---
## When to Use
Use when adding a new controller, route, or admin/CRUD endpoint to a Symfony project that follows the invokable-controller convention: class-level #[Route(name: self::ROUTE)], a public const string ROUTE constant, constructor-promoted dependencies, and a single __invoke method. Covers list, detail, create, update and delete controllers — as HTML forms or as a JSON API with #[MapRequestPayload] request DTOs and $this->json() responses — plus the supporting DTO/form/handler/template pieces. Do not use for EasyAdmin dashboards, message handlers, or projects using action-method controllers.

## Procedure
1. Derive all names before writing code.
- Directory: src/Controller/<Domain>/<Subdomain>/ — the subdirectory disambiguates (e.g. Shop/Product, Shop/Store/Price).
- Class/file name: <Verb><Action>Controller (ListController, DetailController, CreateController, UpdateController, DeleteController).
- Route constant: public const string ROUTE = '<entity>:<scope>:<action>' — e.g. product:administration:create, identity:login. Lowercase, colon-separated, hyphens for multi-word actions (identity:generate-otp).
- URL path: `/administration/<entity>` for the collection and `/administration/<entity>/{<entity>}` for one resource; nest child resources (`/administration/shop/{shop}/store`); public auth routes like `/identity/auth/login`.
- Methods: `[Request::METHOD_GET]` for read-only; `[Request::METHOD_GET, Request::METHOD_POST]` for HTML forms; a REST-shaped resource keeps those two paths and splits by verb — POST create on the collection path, PATCH update and DELETE delete on the item path. Always `Request::METHOD_*` constants, never plain strings.
- Check an existing sibling controller in the same directory first and mirror its exact style (route-name pluralization, path shape).
- Class names never repeat the domain that already lives in the namespace: inside App\Controller\MainMenu\ it is ListController, the handler is ListHandler, and the DTOs are RequestDto / ResponseDto / ParentDto.
2. Create the controller file from ListController.php, which ships next to this skill — as do DetailController.php, CreateController.php, UpdateController.php and DeleteController.php: concrete `Product` names, wired to their handlers and Request/Response DTOs as JSON API controllers ($this->json() out, #[MapRequestPayload] on writes), ready to copy into src/Controller/<Domain>/<Subdomain>/.

Rules: declare(strict_types=1); always; class-level #[Route] with each named argument on its own line; final class extending AbstractController; typed constant public const string ROUTE (no $, PHP 8.3+); explicit constructor with promoted private readonly properties and an empty body {} even when empty; __invoke takes NO Request parameter when unneeded; use statements ordered project classes first then Symfony, alphabetical.

3. For form-based create/update controllers, use this __invoke flow:

public function __invoke(Request $request): Response
{
    $requestDto = new RequestDto();
    $form = $this->createForm(ProductType::class, $requestDto);

    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $this->createHandler->__invoke($requestDto);

        $this->flashMessage->success('product.create.flash.success');

        return $this->redirectToRoute(ListController::ROUTE);
    }

    return $this->render('Administration/Product/Create.html.twig', [
        'form' => $form->createView(),
    ]);
}

Signature rules: route parameters come FIRST in __invoke, Request $request LAST — __invoke(Store $store, Request $request) for entities resolved by value resolver, or __invoke(string $shop, Request $request) when the param is converted via an enum (Shop::from($shop)). Current user: #[CurrentUser] User $currentUser (nullable ?User = null for optional). Throw NotFoundHttpException with a translation key for missing/invalid data; for an invalid form submission render with new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY).
4. For API (JSON) controllers, use #[MapRequestPayload] for the request payload and a response DTO:

use App\Dto\Product\Create\RequestDto;
use App\Dto\Product\Create\ResponseDto;

public function __invoke(
    #[MapRequestPayload]
    RequestDto $requestDto,
): Response {
    $product = $this->createHandler->__invoke($requestDto);

    return $this->json(new ResponseDto($product));
}

Rules: import MapRequestPayload from Symfony\Component\HttpKernel\Attribute; validator attributes (#[Assert\...]) on the request DTO make a failed validation return 422 automatically — no manual checks; secrets (passwords, tokens) get #[\SensitiveParameter] on the promoted constructor parameter; never hand-build a JsonResponse and never return raw arrays — the body is always the action's ResponseDto; no static factory methods on DTOs — use the constructor directly (exception: `App\Dto\<Entity>\Translation\Create\ResponseDto::fromArray()`, which builds a locale => value map); the success response carries the resource data (the created/updated entity, or the resource the endpoint is about) — never a status-only DTO like {"status":"ok"}; errors use a dedicated ErrorResponseDto (single error field) with the appropriate HTTP status, not an error field mixed into the success DTO; when the current user is needed, inject #[CurrentUser] User $currentUser (nullable ?User = null for optional) rather than reading it from the token storage; the controller stays a thin renderer — all checks and writes go through the handler.
5. Scaffold the supporting pieces alongside the controller:
- DTO: src/Dto/<Entity>/<Action>/ — RequestDto.php for input and ResponseDto.php for the output (src/Dto/Product/Create/RequestDto.php, src/Dto/Product/Create/ResponseDto.php). Final class, public typed properties, validator attributes (#[Assert\...]) where needed on the request side, no static factory methods (constructors only). API controllers pair RequestDto with ResponseDto and a shared ErrorResponseDto (errors) instead of a single DTO.
- Form: App\Type\<Entity>\ProductType (src/Type/Product/ProductType.php) — one form type per entity; extends AbstractType, buildForm with labeled fields plus a SubmitType, configureOptions sets 'data_class' to the DTO bound to the action (RequestDto on create).
- Handler: App\Application\<Domain>\CommandHandler (writes) or QueryHandler (reads) — final readonly class with __invoke; the controller calls it directly: $this->handler->__invoke().
- Flash: inject the project's FlashMessage service (success/info/warning/error) with messages as translation keys (e.g. product.create.flash.success).
- Template: templates/<Scope>/<Entity>/<Action>.html.twig extending the scope base (e.g. Administration/base.html.twig) with title/page_title/content blocks; the controller renders it by relative path ('Administration/Product/Create.html.twig').
- Translations: add the new keys (title, page_title, form labels, flash messages) to the domain's translation file.
- Permissions: if the project centralizes roles (e.g. a FeatureFlag enum with ROLE_-prefixed values), add a case and place #[IsGranted(FeatureFlag::AdminProductCreate->value)] directly below the #[Route] attribute.
6. Cross-reference routes via constants in PHP, literals only in Twig: $this->redirectToRoute(ListController::ROUTE, ['shop' => $shop->value]) and $this->urlGenerator->generate(OtherController::ROUTE) — never literal route names in PHP code (this applies to authenticators and services too). In Twig templates use path('product:administration:create', {shop: shop.value}) literals.
7. When scaffolding a brand-new project (via the symfony-scaffold fish function, which takes its templates from $SYMFONY_SCAFFOLD_TEMPLATES or the templates/ dir beside the function file — symlinks resolved), the stack also copies two Doctrine base classes that all persistence code must build on — copy them together with the stack files:
- src/Entity/AbstractEntity.php — an empty @internal marker; every entity is final class Xxx extends AbstractEntity.
- src/Repository/AbstractRepository.php — a template-typed ServiceEntityRepository (T of AbstractEntity) with save($entity, bool $flush = false) and remove($entity, bool $flush = false); every repository is final class XxxRepository extends AbstractRepository with /** @extends AbstractRepository<Xxx> */ and parent::__construct($registry, Xxx::class) in its constructor. Use ->save($entity, flush: true) / ->remove($entity, flush: true) instead of raw EntityManager persist/flush.
If an existing project is missing these files, copy them from the template (namespaces App\Entity / App\Repository work as-is with the standard App\ prefix) before writing entities or repositories.
## Pitfalls
- name: self::ROUTE must reference the constant — duplicating the literal route name inside the #[Route] attribute invites drift.
- Route names are globally unique across the app; verify with bin/console debug:router before and after scaffolding.
- Never add action methods (public function index(), public function create()) — this convention is strictly one __invoke per controller; if you need two endpoints, split into two controllers.
- API controllers with #[MapRequestPayload] take no Request parameter — the payload resolver handles the body; never manually json_decode the request content.
- The file name must match the class name exactly and the namespace must mirror the directory; linters enforce both.
- If the project has a formatter/linter (e.g. mago with mago lint / mago format --check, or PHP-CS-Fixer), run it after scaffolding; CI typically fails on both.
- Do not skip AbstractEntity/AbstractRepository when a project lacks them — entities and repositories written directly against Doctrine without the base classes break the convention family (and the repository save/remove helpers are the expected persistence API).
- Route parameters that are enums: accept string in __invoke and convert with Enum::from($value) inside the method, not in the signature.

## Verification
1. bin/console debug:router shows the new route with the expected path, name, and methods.
2. php -l on the new controller file reports no syntax errors.
3. The project's linter and formatter pass (e.g. `mago analyze`, `mago lint`, `mago format --check`).
4. GET on the new route returns 200 (or a redirect for unauthenticated admin routes); a valid form POST returns 302 to the list route.
5. If a template was added, bin/console lint:twig templates/<new template>.twig passes and the page renders with the form.
6. Every route cross-reference in PHP uses another controller's ROUTE constant (redirectToRoute or urlGenerator->generate), not a literal route name.