---
name: "doctrine-entity-writer"
description: "Write Doctrine entities in a FrankenPHP Symfony app following house conventions: AbstractEntity, public properties, translation entities, AbstractRepository and indexes."
version: 4
created: "2026-08-15"
updated: "2026-08-15"
---
# Doctrine Entity Writer

## When to Use
Use when creating a new Doctrine entity or modifying an existing one in `src/Entity/` of a FrankenPHP Symfony app (the stack scaffolded by `symfony-scaffold`), adding relations, translation (multilingual) entities, indexes, custom column types, or companion repositories.

## Core Conventions (shared by all entities)
- `declare(strict_types=1);` + `namespace App\Entity;`
- `final class {name} extends AbstractEntity` — `App\Entity\AbstractEntity` is an empty `@internal` marker; every entity extends it
- `#[ORM\Entity(repositoryClass: {name}Repository::class)]` — except owned translation/child entities, which use bare `#[ORM\Entity]`
- **Public typed properties, no getters/setters** (only when a framework interface forces them, e.g. `User` implements `UserInterface`)
- `private(set)` visibility for immutable fields (`id`, `uuid`, `path`, …)
- Explicit default values on optional fields: `= null`, `= false`, `= 0`, `= ''`
- Constructor sets ALL state: required params first, optional params with defaults after
- Every `Collection` property initialized with `new ArrayCollection()` in the constructor
- API-facing entities get a `toResponseObject(...): {action}ResponseDto` method and `use OpenApi\Attributes as OA;` with `#[OA\Property]` (optionally `example:`) on exposed columns
- `{action}` is by default "Default" - so the name in the entity would become `DefaultResponseDto`
- Naming strategy is `underscore_number_aware` (`uploadedAt` → `uploaded_at`), so plain `#[ORM\Column]` infers the snake_case column name

## Templates

### Basic entity
```php
<?php

declare(strict_types=1);

namespace App\Entity;

use App\Dto\{name}\Response\{action}ResponseDto;
use App\Repository\{name}Repository;
use Doctrine\ORM\Mapping as ORM;
use OpenApi\Attributes as OA;

#[ORM\Entity(repositoryClass: {name}Repository::class)]
final class {name} extends AbstractEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) int $id;

    #[ORM\Column(length: 255)]
    public string $name;

    #[ORM\Column]
    public bool $active = true;

    public function __construct(string $name, bool $active = true)
    {
        $this->name = $name;
        $this->active = $active;
    }

    public function toResponseObject(): {action}ResponseDto
    {
        return new {action}ResponseDto(
            $this->id,
            $this->name,
            $this->active,
        );
    }
}
```

### Identifier choices
- Auto-increment: `#[ORM\Id] #[ORM\GeneratedValue] #[ORM\Column] public private(set) int $id;`
- UUID: `#[ORM\Id] #[ORM\Column(type: UuidType::NAME)] public private(set) Uuid $uuid;` — set `$this->uuid = Uuid::v7();` in the constructor; `UuidType` is `Symfony\Bridge\Doctrine\Types\UuidType`
- Composite PK: multiple `#[ORM\Id]` properties
- OneToOne-FK-as-PK: `#[ORM\Id] #[ORM\OneToOne] #[ORM\JoinColumn] public Season $season;`

### Column types
- string: always explicit `length:` — `6` for `locale` keys, `8` for locale codes like `cs_CZ`, `512` for URLs/paths, `10_000` for long text (numeric separator!)
- int: plain `#[ORM\Column]`; large numeric values use `type: Types::BIGINT`
- date/datetime: `\DateTime` (mutable!) + `type: Types::DATE_MUTABLE` / `Types::DATETIME_MUTABLE`; assign `new \DateTime()` in the constructor or a lifecycle callback; use `DateTimeImmutable` only for pure computation
- bool/float: plain `#[ORM\Column]`
- enum: `#[ORM\Column] public SubmissionState $state = SubmissionState::Pending;` (inferred from the property type); add `enumType: X::class, length: 32` only when the SQL type must be pinned
- JSON: `/** @var array<string> */ #[ORM\Column(type: 'json')] public array $roles = [];`
- custom DBAL type: `#[ORM\Column(type: SeasonResultType::NAME)]` — types are registered in `config/packages/doctrine.yaml` under `dbal.types`. The resulting class must extend `Doctrine\DBAL\Types\Type` with `convertToPHPValue`/`convertToDatabaseValue`
- nullable: `nullable: true` + `?Type $x = null`
- unique: `unique: true`; DB default: `options: ['default' => 1]`

### Relations
- ManyToOne (owning side): `#[ORM\ManyToOne] #[ORM\JoinColumn(nullable: false)]` — targetEntity is inferred from the typed property; add `cascade: ['persist']` when the parent should cascade persist to the child
- FK referencing a UUID column: `#[ORM\JoinColumn(nullable: true, referencedColumnName: 'uuid', name: 'image_uuid')]` (explicit `name:`/`referencedColumnName:` are the house style even though the naming strategy would derive them)
- OneToMany (inverse side): `#[ORM\OneToMany(mappedBy: '{name}', targetEntity: {name}::class)]` with a `/** @var Collection<int, {name}> */` docblock; add `orphanRemoval: true` for owned children
- ManyToMany: owning side `#[ORM\ManyToMany(targetEntity: Season::class, inversedBy: 'seasons')] #[ORM\JoinTable('season_sponsor')]`; inverse side uses only `mappedBy`
- `targetEntity:` is written explicitly on inverse sides (OneToMany/ManyToMany) and on ManyToOne only inside multi-attribute lines; typed ManyToOne may omit it

### Translation (multilingual) pattern
Parent entity:
```php
/** @var Collection<string, {name}Translation> */
#[ORM\OneToMany(
    mappedBy: '{name}',
    targetEntity: {name}Translation::class,
    cascade: ['persist', 'remove'],
    indexBy: 'locale',
)]
public Collection $translations;
```
Child entity (bare `#[ORM\Entity]`, no repositoryClass, composite PK):
```php
#[ORM\Entity]
final class {name}Translation extends AbstractEntity
{
    #[ORM\Id]
    #[ORM\ManyToOne(
        targetEntity: {name}::class,
        inversedBy: 'translations',
        cascade: ['persist'],
    )]
    #[ORM\JoinColumn]
    public {name} ${name};

    #[ORM\Id]
    #[ORM\Column(length: 6)]
    public private(set) string $locale;

    #[ORM\Column]
    public string $name;

    public function __construct({name} ${name}, string $locale, string $name)
    {
        $this->{name} = ${name};
        $this->locale = $locale;
        $this->name = $name;
    }
}
```
Parent constructor takes an `CreateTranslationDto` and loops its locales:
```php
foreach ($translations->name->toArray() as $locale => $value) {
    \assert($value !== null, 'The translation value cannot be null');

    $this->addTranslation(new Translation($this, $locale, $value));
}
```
Helper (idempotent, keyed by locale):
```php
public function addTranslation(Translation $translation): void
{
    if ($this->translations->containsKey($translation->locale)) {
        return;
    }

    $this->translations->set($translation->locale, $translation);
}
```
Responses flatten translations with `TranslationObjectDto::fromArray(\array_column($this->translations->toArray(), 'name', 'locale'))`.

### Bidirectional collection add/remove (Season pattern)
```php
public function addSubmission(Submission $submission): void
{
    if (!$this->submissions->contains($submission)) {
        $this->submissions->add($submission);
        $submission->season = $this;
    }
}
```

### Class-level indexes
Use **column names** (snake_case), not property names:
```php
#[ORM\Index(columns: ['week'], name: 'idx_week')]
#[ORM\Index(columns: ['state', 'season_id', 'activity_id'], name: 'idx_submission_state_season_activity')]
```
Names are descriptive (`idx_...`, `idx_week`); stacking multiple `#[ORM\Index]` attributes is normal.

### Timestamps / lifecycle callbacks
```php
#[ORM\HasLifecycleCallbacks]
final class Submission extends AbstractEntity
{
    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    public \DateTime $updatedAt;

    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    public \DateTime $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTime();
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function updateTimestamps(): void
    {
        $this->updatedAt = new \DateTime();
    }
}
```

### Secrets
`#[SensitiveParameter]` on any constructor parameter or setter that carries a token (user password, tokens, anything security related).

## Repository (mandatory companion for standalone entities)
`App\Repository\{name}Repository`:
```php
/**
 * @extends AbstractRepository<{name}>
 */
final class {name}Repository extends AbstractRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, {name}::class);
    }
}
```
- `AbstractRepository` (template-typed over `AbstractEntity`) provides `save($entity, bool $flush = false)` and `remove($entity, bool $flush = false)` — use these instead of raw EM persist/flush
- Inject other repositories/services via constructor before `parent::__construct($registry, ...)`
- Translation child entities have **no** repository — they are only reached through cascade

## After writing the entity
1. `just fmt` — mago formatter
2. `just lint` — mago linter with the doctrine integration enabled
3. `just analyze` — mago static analysis

## Pitfalls
1. Forgetting `new ArrayCollection()` in the constructor → Doctrine throws when the lazy proxy initializes the collection
2. Writing getters/setters "by habit" — this codebase exposes public properties
3. Missing `private(set)` on id/uuid — those are immutable
4. Using property names instead of column names in `#[ORM\Index]`
5. Using `DateTimeImmutable` for DB columns — the house style is mutable `\DateTime` + `Types::DATETIME_MUTABLE`
6. Translation child without `indexBy: 'locale'` on the parent side, or missing the `containsKey` guard in `addTranslation`
7. Custom DBAL type not registered in `config/packages/doctrine.yaml` under `dbal.types`
8. Missing `#[OA\Property]` on API responses (OpenAPI doc is generated from attributes)
9. Skipping `just lint`/`just analyze` — mago's doctrine integration catches most mapping mistakes

## Verification
- `just lint` and `just analyze` pass with no new findings
- `frankenphp php-cli bin/console doctrine:schema:validate` reports no mapping issues
- The project's test suite `just test` still passes when the entity is touched by features