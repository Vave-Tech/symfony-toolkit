# symfony-scaffold.fish
#
# Scaffold a brand-new Symfony app with the FrankenPHP stack:
#   1. `symfony new --webapp` (symfony CLI) for the app itself
#      (Symfony 8.1: plain `symfony new` is minimal; --webapp = doctrine+migrations,
#       twig, asset-mapper+stimulus, messenger, mailer, security, ...)
#   2. Copies: Justfile, setup.sh, Caddyfile, mago.toml, AGENTS.md,
#      src/Command/Generate{Diff,Squash}MigrationCommand.php,
#      src/Trait/DoctrineNamespaceTrait.php,
#      src/Entity/AbstractEntity.php,
#      src/Repository/AbstractRepository.php
#   3. Patches:
#      - Caddyfile: site name -> <name>.local
#      - config/services.yaml: alias Doctrine\Migrations\DependencyFactory
#        (required for autowiring the custom migration commands)
#      - .env: per-environment sqlite DB + messenger auto_setup=0
#   4. ./setup.sh  (installs just, FrankenPHP, fnm/Node, bin/composer)
#   5. bin/composer require --dev mago + doctrine-fixtures-bundle + phpunit
#   6. just init
#
# Usage: symfony-scaffold <project-dir> [extra `symfony new` flags...]
# Templates: $SYMFONY_SCAFFOLD_TEMPLATES, else templates/ next to this function

function symfony-scaffold --description 'Scaffold a new FrankenPHP Symfony app'
    set -l name $argv[1]
    if test -z "$name"
        echo 'Usage: symfony-scaffold <project-dir> [symfony new flags...]' >&2
        return 1
    end

    # Template dir: $SYMFONY_SCAFFOLD_TEMPLATES, else templates/ next to this function
    # (symlinks are resolved, so a function symlinked into fish's functions dir works)
    set -l tpl $SYMFONY_SCAFFOLD_TEMPLATES
    if test -z "$tpl"
        set -l funcfile (status filename)
        if test -n "$funcfile"
            if command -q realpath
                set funcfile (realpath $funcfile)
            end
            if test -d (dirname $funcfile)/templates
                set tpl (dirname $funcfile)/templates
            end
        end
    end
    if test -z "$tpl"
        echo 'ERROR: no template dir. Set SYMFONY_SCAFFOLD_TEMPLATES or source this file from a checkout that contains templates/' >&2
        return 1
    end
    if not test -d $tpl
        echo 'ERROR: template dir not found: '$tpl >&2
        return 1
    end

    if not command -q symfony
        echo 'ERROR: symfony CLI not found. Install it first: https://symfony.com/download' >&2
        return 1
    end

    set -l start_dir (pwd)

    # --- 1. Fresh Symfony app via symfony CLI ---
    echo '== Scaffolding Symfony app (symfony new --webapp) =='
    symfony new "$name" --webapp --no-interaction $argv[2..-1]; or begin
        cd $start_dir
        return 1
    end
    cd "$name"; or begin
        cd $start_dir
        return 1
    end

    # --- 2. Copy stack files ---
    echo '== Copying stack files =='
    cp $tpl/Justfile $tpl/setup.sh $tpl/Caddyfile $tpl/mago.toml $tpl/AGENTS.md .
    touch mago.updater.toml
    mkdir -p src/Command src/Trait src/Entity src/Repository
    cp $tpl/src/Command/GenerateDiffMigrationCommand.php src/Command/
    cp $tpl/src/Command/GenerateSquashMigrationCommand.php src/Command/
    cp $tpl/src/Trait/DoctrineNamespaceTrait.php src/Trait/
    cp $tpl/src/Entity/AbstractEntity.php src/Entity/
    cp $tpl/src/Repository/AbstractRepository.php src/Repository/
    chmod +x setup.sh

    # --- 3. Patches ---
    echo '== Patching Caddyfile =='
    sed -i "s|{{NAME}}\.local|$name.local|" Caddyfile

    echo '== Patching config/services.yaml (DependencyFactory alias) =='
    sed -i "s|        resource: '../src/'|&\\n\\n    # alias for autowiring Doctrine Migrations (see DoctrineMigrationsBundle)\n    Doctrine\\\\Migrations\\\\DependencyFactory: '@doctrine.migrations.dependency_factory'|" config/services.yaml
    grep -q 'Doctrine.Migrations.DependencyFactory' config/services.yaml; or begin
        echo 'ERROR: services.yaml patch failed' >&2
        cd $start_dir
        return 1
    end

    echo '== Patching .env (sqlite per-environment DB, messenger auto_setup=0) =='
    # fresh --webapp .env defaults to postgresql; switch to sqlite, per-environment file
    sed -i 's|^DATABASE_URL="postgresql://.*|DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"|' .env
    sed -i 's|auto_setup=1|auto_setup=0|' .env

    # --- 4. Tools: just, FrankenPHP, fnm/Node, bin/composer ---
    echo '== Running setup.sh =='
    ./setup.sh; or begin
        cd $start_dir
        return 1
    end

    # --- 5. Stack dependencies (dev) ---
    echo '== Adding mago + doctrine-fixtures-bundle + phpunit =='
    bin/composer require --dev --no-interaction carthage-software/mago doctrine/doctrine-fixtures-bundle phpunit/phpunit; or begin
        cd $start_dir
        return 1
    end

    # --- 6. Init ---
    echo '== just init =='
    just init; or begin
        cd $start_dir
        return 1
    end

    cd $start_dir
    echo ''
    echo 'Done! Next steps:'
    echo '  cd '$name
    echo '  git add -A && git commit -m "scaffold: FrankenPHP stack"'
    echo '  just run'
end
