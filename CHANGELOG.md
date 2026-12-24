# Changelog

All notable changes to this project are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

**Pre-1.0, breaking changes land in MINOR releases.** The version number is not
promising otherwise until 1.0.

## [Unreleased]

## [0.3.0] - 2026-12-24

### Fixed

- **BREAKING: `minimum`, `maximum`, `const` and `enum` accepted numbers past 2^53
  that break them.** They compared an integer with a float after rounding the
  integer, so `{"maximum": 9007199254740992.0}` accepted 9007199254740993. They
  compare exactly now, as the exclusive bounds already did.
- **BREAKING: two equal floats at or past 2^53 no longer count as known to be
  equal.** `json_decode` turns an integer past 2^63 into a float, so
  `{"const": 18446744073709551615}` accepted 18446744073709551616. When a number
  equals a bound, `const` or `enum` value and either is such a float, the document
  is invalid, with the new code `number_not_exact`, inside `not` and `anyOf` too.
  Integers up to 2^63 are exact and are not affected. **What to do:** carry larger
  numbers as strings, and add the code if you `match` on every code without a
  `default`.

## [0.2.0] - 2026-12-24

Nothing to do on upgrade unless you match exhaustively on `ValidationError`
codes (see Added). A schema that compiled under 0.1 compiles now and gives the
same verdicts.

### Added

- **`anyOf`, `exclusiveMinimum` and `exclusiveMaximum`.** 0.1 refused a schema
  that used them; now they are checked at compile time and evaluated. If you
  rewrote a schema to avoid them, you can put them back.
  - An empty `anyOf`, or one that is not a list of schemas, is refused at compile
    time.
  - Every `anyOf` branch tried counts against `maxSteps`. Running out makes the
    document invalid, even where a later branch would have matched. If a
    legitimate schema hits it, raise `maxSteps`.
  - The draft-4 boolean form (`"exclusiveMinimum": true`) is refused at compile
    time. Write the bound itself: `{"exclusiveMinimum": 5}`.
  - The exclusive bounds compare an integer with a float exactly, including past
    2^53.
- **Three error codes:** `any_of_none`, `number_not_above_exclusive_minimum` and
  `number_not_below_exclusive_maximum`. Only a schema using the new keywords can
  produce them. If you `match` on every code without a `default`, add them.
- **A keyword starting with `x-` is accepted as an annotation, and is NEVER
  enforced.** 0.1 refused it. If you relied on that refusal to catch `x-` keys,
  check for them yourself. Every other unknown keyword is still refused, so a
  misspelt assertion cannot pass silently.

### Changed

- **Tests:** the new keywords run against cases shared with the JS package, read
  from its repository. Nothing to do.

- **Docs:** the README and `AGENTS.md` say this package is on the Fancy MCP catalog server, which it is. No code changed; nothing to do.

## [0.1.0] - 2026-11-25

### Added

- The package (CC-fancy-0068): a fail-closed JSON Schema 2020-12 validator, the
  PHP twin of `@particle-academy/fancy-schema`. `FancySchema::compile()` /
  `compileJson()` and `CompiledSchema::validate()` / `validateJson()`, returning
  a `Result` of `ValidationError`s that carry a JSON pointer and a stable `code`.
- Keywords: `$ref` (`#/$defs/<name>`), `type`, `properties`, `required`,
  `additionalProperties`, `items`, `allOf`, `oneOf`, `not`, `const`, `enum`,
  `minimum`, `maximum`, `minLength`, and boolean schemas.
- Fail-closed compilation: any other keyword, a `$ref` outside the root
  `$defs`, an unresolvable `$ref`, a same-location `$ref` cycle, another
  dialect or a malformed keyword value throws `SchemaException`, listing every
  problem.
- `Limits`: schema and document bytes, depth and node count, evaluation depth,
  an evaluation step budget, and an error cap. Each has a secure default and
  each is configurable.
- No runtime dependency beyond PHP `^8.4`, `ext-json` and `ext-mbstring`. Pest
  `^5` as the test dependency.
