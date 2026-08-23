---
name: "update-scaffold-mago-toml"
description: "Update the symfony-scaffold template's mago.toml by copying it from the current working directory."
version: 2
created: "2026-08-15"
updated: "2026-08-24"
---
## When to Use
Use when the user wants the `symfony-scaffold` templates to pick up the current project's mago.toml (linter/formatter config). The CWD must contain a mago.toml; the target is `<repo>/templates/mago.toml`, where `<repo>` is the symfony-toolkit checkout that contains this skill.

## Procedure
1. Resolve the repo root from this skill's own location (the skills dir is symlinked into the agent's skills dir, so resolve the symlink): `REPO=$(dirname $(dirname $(realpath ~/.pi/agent/skills/update-scaffold-mago-toml)))`. Target is `$REPO/templates/mago.toml`.
2. Verify the CWD has a mago.toml: `test -s mago.toml` — if missing or empty, stop and tell the user instead of clobbering the template.
3. Show what will change: `diff mago.toml $REPO/templates/mago.toml` (an 'only in' / no-diff result is fine to proceed past).
4. Copy it over: `cp mago.toml $REPO/templates/mago.toml`.
5. Confirm the sync: `diff -q mago.toml $REPO/templates/mago.toml` must exit 0.

## Pitfalls
- Do not copy mago.updater.toml — it is intentionally not a template; the symfony-scaffold function touches it empty in each new project.
- If `$REPO/templates/` does not exist, the skill symlink is broken or points at a partial checkout — report that instead of guessing a path.
- The copy fully replaces the template, so a stray/experimental mago.toml in the CWD will affect every future scaffold.

## Verification
1. `diff -q mago.toml $REPO/templates/mago.toml` exits 0 (files identical).
