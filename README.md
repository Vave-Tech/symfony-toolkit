# symfony-toolkit

Scaffolds a brand-new FrankenPHP Symfony app (Symfony 8.1, `symfony new --webapp`) with the full house stack: Justfile, setup.sh, Caddyfile, mago, custom migration commands, Doctrine base classes, sqlite-per-env, and phpunit.

## Contents

- `symfony-scaffold.fish` — the `symfony-scaffold <project-dir> [flags...]` fish function
- `templates/` — files copied/patched into every new app (Caddyfile, Justfile, mago.toml, AGENTS.md, setup.sh, `src/Command/`, `src/Trait/`, `src/Entity/AbstractEntity.php`, `src/Repository/AbstractRepository.php`)
- `skills/` — companion AI agent skills (pi/codex-style `SKILL.md`); two of them ship copy-out templates beside the `SKILL.md`:
  - `symfony-controller-scaffold` — invokable-controller conventions (class-level `#[Route(name: self::ROUTE)]`, `public const string ROUTE`, verb-first naming, JSON API with `$this->json()` and `#[MapRequestPayload]`, DTO/form/handler pieces, Doctrine base classes). Bundled: `ListController.php`, `DetailController.php`, `CreateController.php`, `UpdateController.php`, `DeleteController.php` — minimal controllers wired to their handlers and Request/Response DTOs, copied into `src/Controller/<Domain>/<Subdomain>/` (concrete `Product` names; rename on copy)
  - `doctrine-entity-writer` — entity conventions on top of `AbstractEntity`/`AbstractRepository` (public properties, translations, indexes). Bundled: `RepositoryReference.php` — the whole repository class, copied into `src/Repository/{name}Repository.php` (`{name}` placeholders)
  - `update-scaffold-mago-toml` — sync `mago.toml` from a working project into the scaffold templates (no bundled files)

## Requirements

- [fish](https://fishshell.com/) — the scaffold function
- [symfony CLI](https://symfony.com/download) — the function wraps `symfony new`
- Agent skills are optional; they follow the `SKILL.md` convention, so any harness that reads them works

## Install

Symlink the function and the skills. The repo stays the single source of truth; edits apply immediately:

```sh
# scaffold function (fish)
ln -s /path/to/symfony-toolkit/symfony-scaffold.fish ~/.config/fish/functions/

# agent skills, into your harness's skills dir
ln -s /path/to/symfony-toolkit/skills/* ~/.pi/agent/skills/
```

| Harness | Skills dir |
|---|---|
| pi | `~/.pi/agent/skills/` |
| Claude Code | `~/.claude/skills/` |
| opencode | `~/.config/opencode/skills/` (or per-project `.opencode/skills/`) |

Harnesses without skills support still get the essentials: every scaffolded project ships an AGENTS.md with the key conventions inlined. The bundled templates are not copied by `symfony-scaffold` — they live in the skill directories and are copied by hand (or by the agent) into a project when scaffolding a controller or repository.

The function finds its templates via `$SYMFONY_SCAFFOLD_TEMPLATES`, else `templates/` next to the function file (symlinks resolved). No other fallback.

One-off, no install: `source /path/to/symfony-toolkit/symfony-scaffold.fish`

## Usage

```fish
symfony-scaffold my-app            # -> ./my-app, then just init
symfony-scaffold my-app --edge     # extra flags pass through to `symfony new`
```

Flow: `symfony new --webapp` -> copy templates -> patch Caddyfile/services.yaml/.env -> `./setup.sh` -> `bin/composer require --dev mago doctrine-fixtures-bundle phpunit/phpunit` -> `just init`.

## Maintaining templates

Edit files in `templates/` directly; the installed symlinks pick changes up immediately (no reinstall). To sync the linter config from a working project: copy its `mago.toml` over `templates/mago.toml` (`mago.updater.toml` is intentionally not a template).
