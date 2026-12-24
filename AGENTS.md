# Using particle-academy/fancy-schema — guide for agents

How an agent installs and uses this package in a consumer app. What the package
is, is in [README.md](./README.md). Notes for working ON this repo's code are in
[CONTRIBUTING.md](./CONTRIBUTING.md).

## Install

```bash
composer require particle-academy/fancy-schema
```

- PHP `^8.4` with `ext-json` and `ext-mbstring`. No other dependency, and no
  framework: it works in Laravel and outside it.

## Find it on the Fancy MCP server

Listed on the Fancy MCP catalog server (`https://ui.particle.academy/mcp`,
MCP id `fancy-ui`). Find it with
`search-backend-packages` (stack `php`). The TypeScript twin is
`@particle-academy/fancy-schema`.

## API essentials

```php
use ParticleAcademy\FancySchema\FancySchema;
use ParticleAcademy\FancySchema\Limits;
use ParticleAcademy\FancySchema\SchemaException;

$schema = FancySchema::compile(json_decode($schemaJson));    // or compileJson($schemaJson)
$result = $schema->validate(json_decode($documentJson));     // or validateJson($documentJson)

$result->valid;      // bool
$result->errors;     // list<ValidationError>: code, keyword, instancePath, schemaPath, message, detail
$result->truncated;  // true when maxErrors cut the list

FancySchema::validate($schema, $document);                   // compile + validate, one call
FancySchema::compile($schema, new Limits(maxSteps: 50_000)); // every limit is a named argument
```

Compile once and reuse the `CompiledSchema` for many documents.

## Traps

- **A schema with any unsupported keyword THROWS** `SchemaException`
  (`reason: unsupported_keyword`), including `pattern`, `if`/`then`,
  `maxLength`, `minItems` and `format`. The JS package would silently ignore
  them. Catch it at boot, not per request: compile when the app starts, so a
  schema the validator cannot evaluate stops the deploy rather than a user.
- **`x-` keys are NEVER enforced.** A keyword starting with `x-` is accepted as an
  annotation and ignored: `"x-maxLength": 5` limits nothing. If a rule matters,
  write it with a supported keyword or check it in your own code. Only the exact
  prefix counts; `X-note`, `x_note` and `xnote` throw.
- **`exclusiveMinimum` / `exclusiveMaximum` are numbers.** The draft-4 boolean
  form throws (`invalid_keyword_value`). Write `{"exclusiveMinimum": 5}`, not
  `{"minimum": 5, "exclusiveMinimum": true}`.
- **A number past 2^63 cannot be compared for equality.** `json_decode` rounds it to
  a float, so a document number equal to a bound, `const` or `enum` value there is
  invalid (`number_not_exact`). The same holds for any float at or past 2^53.
  Integers up to 2^63 are exact. Carry larger numbers as strings.
- **`anyOf` must not be empty**, and each branch tried spends `maxSteps`. When the
  budget runs out the document is invalid (`evaluation_budget_exceeded`), even if
  a later branch would have matched.
- **`$ref` resolves `#/$defs/<name>` only.** A pointer deeper into a
  definition (`#/$defs/a/properties/b`) or anywhere else is `unsupported_ref`.
  Move the target into its own `$defs` entry.
- **Decode with objects** (`json_decode($json)`, not `json_decode($json, true)`).
  With arrays, an empty `{}` in a document becomes `[]` and is read as an
  **array**, so it fails `"type": "object"`. Use `validateJson()` to avoid it. In
  a schema, an empty array is read as the empty schema, which is what it meant.
- **Limits fail closed.** A document past `maxDocumentDepth` (64) or
  `maxDocumentNodes` (100,000) is invalid even against `true`. Raise the limit if
  your documents are legitimately larger.
- **Match on `code`, not `message`.** Messages may be reworded; codes are a
  closed list (`ValidationError::CODES`, `SchemaException::REASONS`).
- **A message never repeats a document value**, so log `instancePath` and
  `detail`. `detail` CAN carry document text: for `additional_property` it is the
  unexpected key.
- **Strings count code points.** `minLength: 1` accepts one emoji.
- **`1.0` is an integer.** JSON has one number type, so a float holding an
  integer satisfies `"type": "integer"` and equals `1` in `const` / `enum`.
- **Integers past `PHP_INT_MAX` are rounded** by `json_decode` to a float before
  this package sees them, so two different ones can compare equal at a bound. Send
  such values as strings. The JS package rounds from 2^53 up, so the two can
  disagree on an exclusive bound there.
