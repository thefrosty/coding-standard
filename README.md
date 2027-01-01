# TheFrostyCodingStandard

[![PHP_CodeSniffer](https://img.shields.io/packagist/dependency-v/thefrosty/coding-standard/squizlabs/php_codesniffer.svg?label=PHP_CodeSniffer)](https://packagist.org/packages/thefrosty/coding-standard)
[![Total Downloads](https://img.shields.io/packagist/dt/thefrosty/coding-standard.svg)](https://packagist.org/packages/thefrosty/coding-standard)
[![License](https://img.shields.io/packagist/l/thefrosty/coding-standard.svg)](https://packagist.org/packages/thefrosty/coding-standard)
[![Build Status](https://github.com/thefrosty/coding-standard/actions/workflows/main.yml/badge.svg)](https://github.com/thefrosty/coding-standard/actions/workflows/main.yml)
[![Donate with $DOGE](https://img.shields.io/static/v1?style=&logo=dogecoin&label=Donation&message=DFMbUjdxuQNJnbA622e7TNSJ3yxAdAWZEW&color=ba9f33)](#)

The shared [PHPCS](https://github.com/PHPCSStandards/PHP_CodeSniffer) coding standard for
[thefrosty/wp-utilities](https://github.com/thefrosty/wp-utilities) and the WordPress plugins, packages and sites
built on it.

## Installation

```bash
composer require --dev thefrosty/coding-standard:^1.1
```

Or `thefrosty/coding-standard:dev-main`, for every change as soon as it's merged.

## Usage

The package is a `phpcodesniffer-standard`: it ships **`TheFrostyCodingStandard`** (`TheFrostyCodingStandard/ruleset.xml`) and
requires the sniffs it uses (WordPress Coding Standards, Slevomat, PHPCompatibility). The
[Composer installer plugin](https://github.com/PHPCSStandards/composer-installer) registers it with PHPCS on
`composer install`, so allow the plugin in your `composer.json`:

```json
"config": {
  "allow-plugins": {
    "dealerdirect/phpcodesniffer-composer-installer": true
  }
}
```

The standard covers:

- WordPress-Docs (with the doc comment checks that don't fit typed PHP turned off) and WordPress i18n
- PSR-12, without `OpeningBraceSpace`, the file header order and spacing checks, `OpenTag.NotAlone` and two trait `use` checks
- array indentation and trailing commas
- selected Slevomat rules, including class member order (`ClassStructure`): uses, enum cases, constants, static
  properties, properties, constructor, static constructors, destructor, static methods and methods, `__invoke()`, then
  magic methods. Within constants, properties and methods the order is public, protected, then private, with static
  members first in each; `phpcbf` can reorder them
- Slevomat guardrails that keep code tidy: strict `in_array()`-style calls (`StrictCall`), no unused or useless
  variables, no useless parentheses, ternaries, `@inheritDoc`, late static binding or default values, `Throwable`
  over `Exception` in type hints, non-capturing `catch`, one constant or property per statement, short `list()`
  (`[...]`), canonical casts, type-hint formatting (union, DNF, `null` last, short names), and spacing around class
  members, constants, properties, `use`, namespaces, attributes and operators (attributes may stay on their target's line)
- `TheFrostyCodingStandard.PHP.ParenthesesAroundNew`, this package's own sniff: no parentheses around a dereferenced
  `new`, so `(new Foo())->bar()` becomes `new Foo()->bar()` (PhpStorm's "Parentheses around the 'new' call can be
  omitted"). It only runs when the lowest PHP version your `testVersion` allows is 8.4 or later, since older PHP can't
  parse the short form; `phpcbf` fixes it
- `TheFrostyCodingStandard.PHP.ReservedConstantName`, also this package's own: no class constant named `NAMESPACE`, which
  PHP 8.6 [deprecates](https://www.php.net/manual/en/migration86.deprecated.php). Say what it's the namespace of, such
  as `ROUTE_NAMESPACE` or `BLOCK_NAMESPACE`
- PHPCompatibility
- excludes `vendor/`, `node_modules/`, `bower-components/`, `wordpress/` and `.js`/`.css` files

Your project's ruleset keeps what is specific to it: the files to check, command-line arguments, the PHP and WordPress
versions and the text domain.

```xml
<?xml version="1.0"?>
<ruleset name="My-Plugin">
    <file>src</file>
    <exclude-pattern>*/tests/*</exclude-pattern>

    <arg value="sp"/>
    <arg name="basepath" value="."/>
    <arg name="colors"/>
    <arg name="extensions" value="php"/>

    <config name="ignore_warnings_on_exit" value="1"/>
    <config name="minimum_supported_wp_version" value="6.8"/>
    <config name="testVersion" value="8.4-"/>

    <rule ref="TheFrostyCodingStandard"/>

    <rule ref="WordPress.WP.I18n">
        <properties>
            <property name="text_domain" type="array">
                <element value="my-plugin"/>
            </property>
        </properties>
    </rule>
</ruleset>
```

Add or exclude rules after `<rule ref="TheFrostyCodingStandard"/>` as usual, e.g. `<rule ref="TheFrostyCodingStandard"><exclude name="…"/></rule>`.
Check that PHPCS sees it with `vendor/bin/phpcs -i`.

## Changing the standard

A change to `TheFrostyCodingStandard/ruleset.xml` changes the standard for every project using it, and tightening a
rule can fail their CI, so say so in the pull request. `tests/phpcs/Pass.php` must pass the standard and
`tests/phpcs/Fail.php` must fail it; CI checks both.

## Releasing

Merging a change to `TheFrostyCodingStandard/` or `composer.json` tags the next version, with a GitHub release
(`.github/workflows/release.yml`): 1.1, 1.2 … 1.9, 1.10. Changes to only the docs, tests or CI don't make a version. For a
new major version, push its tag (such as `2.0`) by hand, and change the branch alias in `composer.json`.

Projects that require `dev-main` pick up changes as soon as they're merged. Projects on `^1.1` get the tagged versions.
