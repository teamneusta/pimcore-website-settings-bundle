# AGENTS.md

Guidance for coding agents working on `teamneusta/pimcore-website-settings-bundle`.
Read the [README](README.md) first: it documents the public API and the configuration.

This is a public open source bundle. Never mention private projects, customers, internal tickets or internal URLs
in code, comments, documentation, commit messages or pull requests.

## What the bundle does

It gives Pimcore's website settings types, documentation and checks: a typed reader, an attribute that describes
each setting on a project's own enum, a chain of reader decorators (getter verification, environment restriction,
events), an audit of the stored settings that also validates them on save, a documentation page in the Pimcore backend,
helpers to add website settings in migrations, a panel in the Symfony profiler and a PHPStan extension that checks
the reads while analysing.

## Supported versions

PHP 8.3 to 8.5, Pimcore 11.5, 12.3 and 2026, Symfony 6.4 and 7.4, see `composer.json` and the CI matrix in
`.github/workflows/tests.yaml`.

- Write PHP 8.3 compatible code, e.g. `(new Foo())->bar()` instead of `new Foo()->bar()`, no property hooks,
  no asymmetric visibility. Functions of newer PHP versions (`array_any()`, `array_first()`, ...) are fine,
  the Symfony polyfills provide them; require the polyfill in a version that has the function (e.g.
  `symfony/polyfill-php85:^1.33` for `array_first()`), since the lowest dependencies may install an older one.
- Version differences are handled at container build time.
- The Admin UI Classic integration is optional: it is only registered if `PimcoreAdminBundle` is installed
  (it is not installable with Pimcore 2026).
- The PHPStan extension (`src/PHPStan/`, `extension.neon`) is only loaded by PHPStan 2, which is no runtime
  dependency; nothing else may use its classes. Its rules reuse the runtime checks (e.g. `ReadContext::fits()`).

## Commands

Everything runs in Docker through the scripts in `bin/`; there is no PHP or Composer on the host.

| Purpose | Command |
|---------|---------|
| Install dependencies | `bin/composer install` |
| Code style | `bin/composer cs:fix` |
| Static analysis | `bin/composer phpstan` |
| Tests (starts and stops a database) | `bin/run-tests` (PHPUnit arguments are passed through) |
| Symfony console of the test app | `bin/console <command>` |
| Switch the Pimcore version | `bin/switch-pimcore-version 11` (or `12`, `2026`) |

- `compose.override.yaml` holds the developer's Pimcore license data. Never print, copy or commit it.
- `bin/switch-pimcore-version` pins the PHP image in `compose.override.yaml` and updates the dependencies;
  `composer.json` is restored automatically. Tell the developer which version is active when you are done.

## Quality gate

Run before every commit, in this order, and only commit if all pass:

1. `bin/composer cs:fix` (include the files it changed)
2. `bin/composer phpstan`
3. `bin/run-tests`

For changes that depend on the Pimcore version, run steps 2 and 3 on every supported version
(`bin/switch-pimcore-version`).

## Code conventions

- `declare(strict_types=1);` in every PHP file. Code comments and PHPDoc in English, short (one or two lines).
- Classes are `final` (and `readonly` where possible) unless they are meant to be extended.
- Mark everything that is not public API `@internal` (class, or constructor only when the class is public API).
- `#[\Override]` on every overriding method (enforced by PHPStan).
- PHPStan runs on level max with bleeding edge. No baseline. Every ignore needs a reason in parentheses:
  `// @phpstan-ignore method.internalClass (reason)`. Prefer precise types; use local type aliases
  (`@phpstan-type`) for array shapes that repeat within a class.
- Services are defined in `config/services*.php` with explicit ids (`neusta_pimcore_website_settings.*`,
  internal ones prefixed with a dot), no autowiring or autoconfiguration, all private.
- Interfaces have no `Interface` suffix; implementations get a descriptive name.
- Tell, don't ask: give objects tasks instead of exposing their internals.

## Backward compatibility

- Public API: everything not marked `@internal`, plus the service ids without a leading dot and the configuration.
  Changing it after a release is a BC break.
- Do not add methods to the `WebsiteSettingReader` interface. New ways to interpret a stored value are new
  `ValueFormat` classes, read with `WebsiteSettingReader::get()`.

## Tests

- `tests/Unit` without database, `tests/Integration` with the Pimcore test kernel from
  `teamneusta/pimcore-testing-framework` (`ConfigurableKernel`, `#[ConfigureExtension]`) and DAMA.
- The test paths mirror `src/`. Integration tests get private services via public aliases
  in `tests/app/config/services.yaml`.
- Write a failing test first when fixing a bug.
- Deprecations triggered by our code, or by its calls into a dependency, fail the tests;
  those the dependencies trigger among themselves are ignored (see `phpunit.xml.dist`).

## Git

- Commit only when asked; never push unless asked.
- Stage only the files you changed (`git add <file>`), never `git add -A` or whole directories.
- Commit messages in English, imperative subject, body explaining what and why.
