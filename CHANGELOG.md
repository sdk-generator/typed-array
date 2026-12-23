# Changelog

All notable changes will be documented here. Version numbering follows [Semantic Versioning](https://semver.org/).

## Unreleased

### Added

- Document [performance across 1.0.2, 1.5.0 and the 2.0 development build](docs/performance.md), including peak memory and the cost of each JSON shape.
- Extend [`TypedCollection` or `TypedMap`](README.md#choose-the-json-shape) to encode a JSON list or object while keeping the original keys in PHP. `TypedArray::jsonSerialize()` now declares `array|object` to support both shapes. Existing collections keep their JSON output.

### 2.0 breaking changes

- Replace `$expected_type` with a protected native property such as `protected int|string $type;`. Collections that omit `$type` accept any value. Read the [migration guide](docs/migration.md) before upgrading.
- Use named subclasses and constructors. The 1.x factories, string-based type lookup, collection rules and convenience methods have been removed. See the [built-in collections](README.md#use-a-built-in-collection) and [object examples](docs/custom-types.md).
- PHP checks constructor input and direct assignments. The inherited `append()` delegates to `offsetSet()`. Subclass overrides of `validate()` and `accepts()` no longer run automatically.
- PHPStan reads collection items as `mixed`. Native PHP restoration no longer rechecks values. See the [migration checklist](docs/migration.md).
- `exchangeArray()` accepts only the same concrete collection class and trusts its contents. Wrap native arrays in the target class before exchanging. See the [limits of native SPL storage](docs/compatibility.md#paths-that-bypass-the-check) for in-place operators, references, iterator writes and restoration.

### Fixed

- An invalid batch leaves the previous contents intact and releases the temporary reference, including when a constructor is called again.
- Untyped collections no longer create dynamic properties.

## [1.5.0] — 2026-12-11

### Added
- **Rules besides the type.** `$item_rules` (`minLength`, `maxLength`, `pattern`, `minimum`, `maximum`, `exclusiveMinimum`, `exclusiveMaximum`, `multipleOf`) and `$array_rules` (`minItems`, `maxItems`, `uniqueItems`), with the meaning they have in JSON Schema. They are checked wherever the type is, plus `minItems` on `unset()`. An unknown rule or a wrong argument is a `LogicException`. See [docs/rules.md](docs/rules.md).
- `TypedArray\RuleViolation`, a `ValueError`, for a value of the right type that breaks a rule. A wrong type is still a `TypeError`.
- `TypedArray::trusted($items)` builds a collection without checking its items, for items already checked (such as those a decoder has just built). Later writes are checked as usual. `GenericArray::trusted()` is refused, because its type comes from the constructor.
- `validateContents()` explicitly validates the current items and collection rules, including after a trusted build.

### Fixed

- Rejected writes preserve stored values and input references. Count-only writes check the number of items without copying the collection.
- Uniqueness compares JSON values recursively and keeps distinct 64-bit integers distinct. Decimal `multipleOf` checks use the value's shortest round-trip representation.
- Checked construction validates each instance's rule declarations. Trusted builds require a type declared as a class property default.

### Performance

- Collections load the rule checks on demand.

## [1.4.1] — 2026-12-08

### Changed
- `TypedArray::of(User::class)` is a `GenericArray<User>` to static analysis (it was `GenericArray<mixed>`), so PHPStan and IDEs know the type of its items. Any other type is still `mixed`. PHPDoc only.
- Tested on PHP 8.6 (CI runs 8.0 through 8.6). The minimum stays PHP 8.0.

## [1.4.0] — 2026-12-03

### Changed
- **New package name: `sdk-generator/typed-array`.** The repository moved to the [sdk-generator](https://github.com/sdk-generator) organization as `typed-array`. Install it with `composer require sdk-generator/typed-array`. It can replace `typedarray/typedarray` at the same version. The old package is abandoned in favour of the new name. Both packages use the `TypedArray` namespace.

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
