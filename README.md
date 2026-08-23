# symfony-toolkit

Scaffolds a brand-new FrankenPHP Symfony app (Symfony 8.1, `symfony new --webapp`) with the full house stack: Justfile, setup.sh, Caddyfile, mago, custom migration commands, Doctrine base classes, sqlite-per-env, and phpunit.

## Contents

- `symfony-scaffold.fish` — the `symfony-scaffold <project-dir> [flags...]` fish function
- `templates/` — files copied/patched into every new app (Caddyfile, Justfile, mago.toml, setup.sh, `src/Command/`, `src/Trait/`, `src/Entity/AbstractEntity.php`, `src/Repository/AbstractRepository.php`)

## Install

```sh
cp symfony-scaffold.fish ~/.config/fish/functions/
rm -rf ~/.config/fish/symfony-scaffold && cp -r templates ~/.config/fish/symfony-scaffold
```

## Usage

```fish
symfony-scaffold my-app            # -> ./my-app, then just init
symfony-scaffold my-app --edge     # extra flags pass through to `symfony new`
```

Flow: `symfony new --webapp` -> copy templates -> patch Caddyfile/services.yaml/.env -> `./setup.sh` -> `bin/composer require --dev mago doctrine-fixtures-bundle phpunit/phpunit` -> `just init`.

## Maintaining templates

Edit files in `templates/` and reinstall (second command above). To sync the linter config from a working project: copy its `mago.toml` over `templates/mago.toml` (`mago.updater.toml` is intentionally not a template).
