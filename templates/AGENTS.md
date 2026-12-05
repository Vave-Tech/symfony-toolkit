# AGENTS.md

Symfony 8.1 + FrankenPHP stack, scaffolded with symfony-toolkit. Tasks via `just`, code quality via mago.

## Code quality — run before a change is considered done

Run all three and fix everything they report:

- `just lint`      (mago lint)
- `just analyze`   (mago analyze)
- `just fmt`       (mago fmt)

## Use the project skills

- New controller/route (list/detail/create/update/delete): follow the `symfony-controller-scaffold` skill — class-level `#[Route(name: self::ROUTE)]`, `public const string ROUTE`, constructor-promoted dependencies, single `__invoke`, verb-first naming.
- New or modified Doctrine entity/repository: follow the `doctrine-entity-writer` skill — extend `AbstractEntity`, use `AbstractRepository`, public properties.
- Tooling config drift: `update-scaffold-mago-toml` skill syncs `mago.toml` back into the scaffold templates.

## Commands

- Tests: `just test` (phpunit)
- Migrations: `just db-migrate-diff`, then `just db-migrate-squash`
