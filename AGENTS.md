# AGENTS.md

This file provides guidance to Claude Code (claude.ai/code) & Grok Build (x.ai.build) when working with code in this repository.

## What This Is

`thefrosty/coding-standard` is a Composer package of type `phpcodesniffer-standard` that ships one PHPCS standard,
**`TheFrostyCodingStandard`**, shared by [thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities) and the
plugins, packages and sites built on it. It moved here from `thefrosty/wp-utilities-dev`. Projects install it as a
`require-dev` dependency and reference it with `<rule ref="TheFrostyCodingStandard"/>`.

There's no PHP library code and no PHPUnit suite: the package is the ruleset, the standard's own sniffs, the PHPCS
fixtures, `composer.json` and the README.

## Code Structure

- `TheFrostyCodingStandard/ruleset.xml` - The standard: WordPress-Docs, WordPress i18n, PSR-12, array rules, Slevomat
  rules incl. `ClassStructure` (public → protected → private, static first) and PHPCompatibility, plus the third-party
  exclude patterns. Projects keep their own files, args, `testVersion`, `minimum_supported_wp_version` and
  `text_domain` in their own ruleset.
- `TheFrostyCodingStandard/Sniffs/` - The standard's own sniffs. PHPCS loads every sniff here with the standard, no
  `<rule>` needed. `PHP/ParenthesesAroundNewSniff.php` reports and fixes `(new Foo())->bar()` (PHP 8.4 allows
  `new Foo()->bar()`) and only runs when the minimum of `testVersion` (else `php_version`, else the running PHP) is 8.4+.
  `PHP/ReservedConstantNameSniff.php` reports class constants named `NAMESPACE`, deprecated in PHP 8.6.
  Sniffs must work with PHP_CodeSniffer 3 and 4 and on PHP 8.1: leave `process()`'s `$stackPtr` untyped and don't use
  typed class constants.
- `composer.json` - Requires the sniff packages the standard uses and dealerdirect's installer, which registers the
  standard with PHPCS (`installed_paths`) on `composer install`.
- `tests/phpcs/Pass.php` must pass the standard and `tests/phpcs/Fail.php` must fail it with `ClassStructure`, `StrictCall`, `UnusedVariable`, `ParenthesesAroundNew` and
  `ReservedConstantName` errors.
  `tests/phpcs/css/JsonFail.php` must fail too: it checks that exclude patterns don't skip PHP files with `css` or `js` in
  their path.
  `tests/` is export-ignored.

## Conventions

- Changing `TheFrostyCodingStandard/ruleset.xml` changes the standard for every project using it: tightening a rule can
  fail their CI, so call that out in the pull request.
- Keep the README's "The standard covers" list in step with the ruleset.
- When a change adds or alters a rule, update the fixtures so CI covers it.

## Build and Linting

CI (`.github/workflows/main.yml`) runs on every pull request:

- `composer validate --strict --no-check-lock`
- `composer install`, then `TheFrostyCodingStandard` is listed by `phpcs -i`, `tests/phpcs/Pass.php` passes and
  `tests/phpcs/Fail.php` fails with `ClassStructure`, `StrictCall`, `UnusedVariable`, `ParenthesesAroundNew` and
  `ReservedConstantName` errors
- `tests/phpcs/css/JsonFail.php` fails with an `UnusedVariable` error

`.github/workflows/typos.yml` spell-checks with `thefrosty/wp-utilities-dev/actions/typos`.

Run the same checks locally before opening a pull request:

```
composer validate --strict --no-check-lock
composer install
vendor/bin/phpcs --standard=TheFrostyCodingStandard --runtime-set testVersion 8.4- tests/phpcs/Pass.php
vendor/bin/phpcs --standard=TheFrostyCodingStandard --runtime-set testVersion 8.4- tests/phpcs/Fail.php # must fail
vendor/bin/phpcs --standard=TheFrostyCodingStandard --runtime-set testVersion 8.4- tests/phpcs/css/JsonFail.php # must fail
```

## Releasing

Merging a change to `TheFrostyCodingStandard/` or `composer.json` tags the next version, with a GitHub release
(`.github/workflows/release.yml`): 1.1, 1.2 … 1.9, 1.10. Changes to only the docs, tests or CI don't make a version. For a
new major version, push its tag (such as `2.0`) by hand, and change the branch alias in `composer.json`.

Projects that require `dev-main` pick up changes as soon as they're merged. Projects on `^1.1` get the tagged versions.
