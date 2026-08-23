---
name: "update-scaffold-mago-toml"
description: "Update the symfony-scaffold template's mago.toml by copying it from the current working directory."
version: 1
created: "2026-08-15"
updated: "2026-08-15"
---
## When to Use
Use when the user wants the `symfony-scaffold` fish function templates to pick up the current project's mago.toml (linter/formatter config). The CWD must contain a mago.toml; the target is ~/.config/fish/symfony-scaffold/mago.toml.

## Procedure
1. Verify the CWD has a mago.toml: `test -s mago.toml` — if missing or empty, stop and tell the user instead of clobbering the template.
2. Show what will change: `diff mago.toml ~/.config/fish/symfony-scaffold/mago.toml` (an 'only in' / no-diff result is fine to proceed past).
3. Copy it over: `cp mago.toml ~/.config/fish/symfony-scaffold/mago.toml`.
4. Confirm the sync: `diff -q mago.toml ~/.config/fish/symfony-scaffold/mago.toml` must exit 0.

## Pitfalls
- Do not copy mago.updater.toml — it is intentionally not a template; the symfony-scaffold function touches it empty in each new project.
- If ~/.config/fish/symfony-scaffold/ does not exist, the scaffold function itself is broken — report that instead of creating a partial template dir.
- The copy fully replaces the template, so a stray/experimental mago.toml in the CWD will affect every future scaffold.

## Verification
1. `diff -q mago.toml ~/.config/fish/symfony-scaffold/mago.toml` exits 0 (files identical).