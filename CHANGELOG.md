# Changelog

All notable changes will be documented here. Version numbering follows [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- **Rules besides the type.** `$item_rules` (`minLength`, `maxLength`, `pattern`, `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum`, `multipleOf`) and `$array_rules` (`minItems`, `maxItems`, `uniqueItems`), with the meaning they have in JSON Schema. They are checked wherever the type is, plus `minItems` on `unset()`. An unknown rule or a wrong argument is a `LogicException`. See [docs/rules.md](docs/rules.md).
- `TypedArray\RuleViolation`, a `ValueError`, for a value of the right type that breaks a rule. A wrong type is still a `TypeError`.
- `TypedArray::trusted($items)` builds a collection without checking its items, for items already checked (such as those a decoder has just built). Later writes are checked as usual. `GenericArray::trusted()` is refused, because its type comes from the constructor.

A collection without rules behaves and performs as before.

## [1.4.1] — 2026-12-08

### Changed
- `TypedArray::of(User::class)` is a `GenericArray<User>` to static analysis (it was `GenericArray<mixed>`), so PHPStan and IDEs know the type of its items. Any other type is still `mixed`. PHPDoc only.
- Tested on PHP 8.6 (CI runs 8.0 through 8.6). The minimum stays PHP 8.0.

## [1.4.0] — 2026-12-03

### Changed
- **New package name: `sdk-generator/typed-array`.** The repository moved to the [sdk-generator](https://github.com/sdk-generator) organization as `typed-array`. Install it with `composer require sdk-generator/typed-array`; the package declares `replace: typedarray/typedarray`, so code that required the old name keeps resolving. `typedarray/typedarray` is abandoned in favour of the new name. The namespace (`TypedArray\\`) and the code are unchanged.

## [1.3.1] — 2026-11-24

### Fixed
- A collection whose type is set in the constructor (`$this->expected_type = 'int'`) could not be unserialized: PHP raised "must not be accessed before initialization". The type is now read from the payload and must be valid.
- A failed `__unserialize()` no longer leaves the object half restored: the payload is validated on an isolated instance first (no subclass constructor runs), then restored.

## [1.3.0] — 2026-11-23

### Changed
- `append()` checked each value twice (it validated, then `ArrayObject::append()` called `offsetSet()`, which validates again). It now goes through `offsetSet()` once: about 30 % less per call.
- Building a collection, `exchangeArray()` and unserialization check the whole list in one tight loop chosen from the declaration, instead of one method call per item: about 25× faster for 100 integers and 40× for 10,000 in the original benchmark, close to a hand-written `is_int` loop. Same rules, same error messages; a subclass that overrides `validate()` or `accepts()` is still asked about every item. See the [benchmark and reproduction instructions](https://github.com/sdk-generator/sdk-benchmark/tree/main/typed-array).

### Added
- Union and nullable types in `$expected_type` (`int|string`, `User|null`, `?int`), the names `int`, `float`, `bool`, `callable`, `iterable`, `mixed`, `false` and `true`, `GenericArray`, `TypedArray::of()`, `accepts()`, `getExpectedType()` and `toArray()`. All additive: existing declarations behave as before. See `docs/types.md`.
- `FloatArray`, the float collection under the name PHP uses (`DoubleArray` stays).
- `isEmpty()`, `first()`, `last()`, `filter()` (same class and type, keys kept) and `map()` (plain array). A subclass that already defines a method with one of these names keeps its own, provided the signature is compatible.
- MIT license and contribution/security policies.
- PHPUnit regression suite with a PHP 8.0–8.5 CI matrix.
- PHPDoc generics for typed collections and initial PHPStan analysis.
- Coverage report generation, minimum coverage enforcement, static-analysis type inference checks, and Dependabot configuration.

### Fixed
- Type validation before `exchangeArray()` replaces items.
- Validation after native `ArrayObject` unserialization.
- Support for class/interface-based collections.
- Correct distinction between open and closed resources.
- String conversion no longer calls `trigger_error()` with an invalid error constant.

### Decided
- The package keeps the name `typedarray/typedarray`; the staged rename to `php-typed-array/php-typed-array` and its `replace` mapping were dropped. Packagist skipped the `develop` branch because it declared a replace on its own registered name.

### Known limitations
- Native SPL iterator writes and `foreach` by reference may modify `ArrayObject` storage without invoking the explicit validators. This behavior is intentionally preserved in the compatible API, tested and documented.
- No stable release of the changes above has been published.

## 1.0.2 — 2024-12-28

Existing stable release. Historical changes predate this curated changelog; see Git history and tags for the complete record.
