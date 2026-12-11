# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

* ...

## [5.1.0] - 2026-12-11

### Added

* Add `if: not-set` modifier to import a config value only when no value exists in `core_config_data` yet (see [#80](https://github.com/semaio/Magento2-ConfigImportExport/issues/80)) by [@therouv](https://github.com/therouv)
* Support encrypted environment variable values via nested placeholders, e.g. `%encrypt(%env(SECRET_KEY)%)%` (see [#82](https://github.com/semaio/Magento2-ConfigImportExport/pull/82)) by [@WouterSteen](https://github.com/WouterSteen)
* Add `--lock` option to `config:data:import` to additionally write imported values to `app/etc/config.php`, making them read-only in the Admin panel (see [#83](https://github.com/semaio/Magento2-ConfigImportExport/pull/83)) by [@dm-vasylenko](https://github.com/dm-vasylenko) 
* Add `--fail-on-error` option to `config:data:import`: when a value cannot be imported (unknown store, missing environment variable, ...), nothing is imported and the command returns an error code instead of reporting the value and returning `0` (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)

### Changed

* Update symfony/yaml dependency to include ^8.0
* Fix import of values with an unknown scope name (e.g. `store` instead of `stores`): they are reported and skipped instead of being written to `core_config_data`, where they could make the configuration unloadable (see [#90](https://github.com/semaio/Magento2-ConfigImportExport/pull/90)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Fix flat YAML export changing values when the file is imported again: numeric strings such as `5.00` or `+49123456789` are quoted, multi-line values keep their line breaks and indentation (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Fix hierarchical export failing with `Undefined array key` when `core_config_data` contains a path with fewer than three parts (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Fix `%encrypt(...)%` for values with several lines, e.g. private keys: the placeholder was encrypted together with the value. A placeholder that is not closed is reported instead of being encrypted (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Import the files of a folder in alphabetical order. The order was left to the file system before, so the result could differ between machines when two files set the same path (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Report config entries with an invalid structure (no scope, no scope ID, a list as value) with their path instead of aborting the import with a PHP error (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)
* Fix `--prompt-missing-env-vars=false` still asking for missing environment variables, and print a note when an `%env(...)%` placeholder is imported as text because its name is not supported (see [#91](https://github.com/semaio/Magento2-ConfigImportExport/pull/91)) by [@DavidLambauer](https://github.com/DavidLambauer)

## [5.0.0] - 2026-05-29

### Changed

* Drop support for PHP 7.x — minimum is now PHP 8.1
* Drop support for symfony/yaml 3.x, 4.x, and 5.x (all EOL) — constraint is now `^6.0|^7.0`, resolves three low-severity Dependabot security advisories
* Fix PHP 8.4 compatibility: add missing return types to console command `execute()` and `configure()` methods (see [#85](https://github.com/semaio/Magento2-ConfigImportExport/issues/85)) by [@simonmaass](https://github.com/simonmaass)

## [4.4.0] - 2024-08-29

### Changed

* Update symfony/yaml dependency to include ^7.0 (see [#79](https://github.com/semaio/Magento2-ConfigImportExport/pull/79)) by [@mp-sb](https://github.com/mp-sb)

## [4.3.0] - 2024-04-18

### Added

* Support import for encrypted configuration values (see [#74](https://github.com/semaio/Magento2-ConfigImportExport/pull/74)) by [@Maksold](https://github.com/Maksold)
* Add support for keeping and not overwriting configuration values in specific environments (see [#75](https://github.com/semaio/Magento2-ConfigImportExport/pull/75)) by [@vpodorozh](https://github.com/vpodorozh)

## [4.2.0] - 2023-09-29

### Added

* Allow running import command with empty directories (see [#71](https://github.com/semaio/Magento2-ConfigImportExport/pull/71)) by [@torhoehn](https://github.com/torhoehn)

### Changed

* Fix theme import behavior where theme names containing a dash could not be resolved (see [#72](https://github.com/semaio/Magento2-ConfigImportExport/pull/72)) by [@Morgy93](https://github.com/Morgy93)

## [4.1.0] - 2023-03-24

### Added

* Support for project-specific resolvers and implement theme code resolver (see [#69](https://github.com/semaio/Magento2-ConfigImportExport/pull/69)) by [@therouv](https://github.com/therouv)

### Changed

* Optimize file export (see [#68](https://github.com/semaio/Magento2-ConfigImportExport/pull/68)) by [@bluec](https://github.com/bluec)

## [4.0.0] - 2023-01-19

### Added

* Export: Specify export file path through a new command option, refactor export file name and file path logic by [@bluec](https://github.com/bluec) and [@therouv](https://github.com/therouv)

### Changed

* Allow numbers in environment variables by [@therouv](https://github.com/therouv)

## [3.10.1] - 2022-10-14

### Changed

* Fix null value regression during import by [@therouv](https://github.com/therouv)
* Fix unit tests by [@therouv](https://github.com/therouv)

## [3.10.0] - 2022-10-13

### Added

* Interactive env var support for local environments by [@peterjaap](https://github.com/peterjaap)
* Option to delete config values by [@DavidLambauer](https://github.com/DavidLambauer)

## [3.9.0] - 2022-09-29

### Changed

* Added some validation checks for environment variables by [@peterjaap](https://github.com/peterjaap)

## [3.8.0] - 2022-09-29

### Added

* Added support and documentation for using environment variables by [@peterjaap](https://github.com/peterjaap)

### Changed

* Added documentation for previously undocumented base feature by [@peterjaap](https://github.com/peterjaap)

## [3.7.0] - 2022-08-17

### Changed

* PHP 8.1 compatibility changes when using YAML export (handling of null values) [@therouv](https://github.com/therouv)

## [3.6.0] - 2022-05-31

### Changed

* Allow PHP 8.1 for Magento 2.4.4 compatibility [@therouv](https://github.com/therouv)

## [3.5.1] - 2022-03-23

### Changed

* Add compatibility to new `symfony/yaml` releases to fix config export command when using `--hierarchical=y` option [@therouv](https://github.com/therouv)
* Allow `symfony/yaml:^6.0` [@therouv](https://github.com/therouv)

## [3.5.0] - 2021-03-13

### Added

* Add feature to recursively import configuration data (#41) [@Maksold](https://github.com/Maksold) [@therouv](https://github.com/therouv)

### Changed

* Use `\Magento\Framework\Console\CommandListInterface` instead of `\Magento\Framework\Console\CommandList` (#40) [@therouv](https://github.com/therouv)

## [3.4.0] - 2020-12-21

### Changed

* Update dependency version constraints [@therouv](https://github.com/therouv)

## [3.3.1] - 2020-08-07

### Changed

* Remove trailing comma for PHP 7.2 compatibility [@therouv](https://github.com/therouv)

## [3.3.0] - 2020-08-06

### Added

* Add `no-cache` option to config import [@therouv](https://github.com/therouv)

### Changed

* Add support for PHP 7.4 and Magento 2.4 ([@DavidLambauer](https://github.com/DavidLambauer)
* Improve docs and code style [@therouv](https://github.com/therouv)
