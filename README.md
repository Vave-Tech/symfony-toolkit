# symfony-toolkit

Scaffolds a brand-new FrankenPHP Symfony app (Symfony 8.1, `symfony new --webapp`) with the full house stack: Justfile, setup.sh, Caddyfile, mago, custom migration commands, Doctrine base classes, sqlite-per-env, and phpunit.

## Contents

- `symfony-scaffold.fish` — the `symfony-scaffold <project-dir> [flags...]` fish function
- `templates/` — files copied/patched into every new app (Caddyfile, Justfile, mago.toml, AGENTS.md, setup.sh, `src/Command/`, `src/Trait/`, `src/Entity/AbstractEntity.php`, `src/Repository/AbstractRepository.php`)
- `skills/` — companion AI agent skills (pi/codex-style `SKILL.md`):
  - `symfony-controller-scaffold` — invokable-controller conventions (class-level `#[Route(name: self::ROUTE)]`, `public const string ROUTE`, verb-first naming, form/DTO/handler pieces, Doctrine base classes)
  - `doctrine-entity-writer` — entity conventions on top of `AbstractEntity`/`AbstractRepository` (public properties, translations, indexes)
  - `update-scaffold-mago-toml` — sync `mago.toml` from a working project into the scaffold templates

## Install

The function finds its templates in this order: `$SYMFONY_SCAFFOLD_TEMPLATES` > `templates/` next to the function file (repo checkout) > `~/.config/fish/symfony-scaffold/`.

**A. Use straight from the repo** (no install):
```sh
source /path/to/symfony-toolkit/symfony-scaffold.fish
symfony-scaffold my-app
```

**B. Classic install** (function available in every shell):
```sh
cp symfony-scaffold.fish ~/.config/fish/functions/
rm -rf ~/.config/fish/symfony-scaffold && cp -r templates ~/.config/fish/symfony-scaffold
```

**C. Custom template location:**
```sh
export SYMFONY_SCAFFOLD_TEMPLATES=/wherever/templates
```

**D. Agent skills (pi):**
```sh
cp -r skills/* ~/.pi/agent/skills/
```

## Usage

```fish
symfony-scaffold my-app            # -> ./my-app, then just init
symfony-scaffold my-app --edge     # extra flags pass through to `symfony new`
```

Flow: `symfony new --webapp` -> copy templates -> patch Caddyfile/services.yaml/.env -> `./setup.sh` -> `bin/composer require --dev mago doctrine-fixtures-bundle phpunit/phpunit` -> `just init`.

## Maintaining templates

Edit files in `templates/` and reinstall (second command above). To sync the linter config from a working project: copy its `mago.toml` over `templates/mago.toml` (`mago.updater.toml` is intentionally not a template).
