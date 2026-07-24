# Changelog

All notable changes to `suhock/phpstan-rules` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.0.0

### Added

- `NoStaticReturnTypeInFinalClassRule` - reports a redundant `static` return type on a method of a class that cannot be
  extended (a `final` class, an `enum`, or an anonymous class), suggesting `self` instead. The
  `allowWhenOverriding` option (default `true`) skips methods whose `static` return type is inherited from an
  overridden parent method or interface, which remains required on PHP 8.4 and earlier.
- `NoPhpstanIgnoreRule` - reports every `@phpstan-ignore`, `@phpstan-ignore-line`, and `@phpstan-ignore-next-line`
  annotation except those whose error identifiers are all present in the configured `allowedIdentifiers` allow list.
  Disabled by default.
