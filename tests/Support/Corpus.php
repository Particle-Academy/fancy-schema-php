<?php

declare(strict_types=1);

namespace ParticleAcademy\FancySchema\Tests\Support;

use RuntimeException;

/**
 * fancy-schema's shared fixtures, read IN PLACE from a fancy-schema checkout.
 *
 * Never copied into this repo: a copy is a fork, and a fork drifts silently.
 * CI checks fancy-schema out at the ref below (ci.yml), and PinTest fails if
 * the two disagree. Locally the envelope's sibling checkout is used.
 */
final class Corpus
{
    /** The fancy-schema tag or full commit SHA CI reads the fixtures from, never a branch. Move with ci.yml. */
    public const PINNED_REF = 'd6a228f327a6200cf16e86740db6b72c78faa617';

    public const RELATIVE_PATH = 'test/fixtures/prism-corpus.json';

    public const KEYWORD_CASES_PATH = 'test/fixtures/keyword-cases.json';

    public static function root(): string
    {
        $env = getenv('FANCY_SCHEMA_ROOT');
        $root = is_string($env) && $env !== '' ? $env : dirname(__DIR__, 3).'/fancy-schema';

        foreach ([self::RELATIVE_PATH, self::KEYWORD_CASES_PATH] as $path) {
            if (! is_file($root.'/'.$path)) {
                // Fail, never skip. A skipped conformance suite is a green tick
                // over zero assertions.
                throw new RuntimeException("{$path} not found under {$root}. Set FANCY_SCHEMA_ROOT to a fancy-schema checkout at ".self::PINNED_REF.'.');
            }
        }

        return $root;
    }

    /** @return object{README: string, source: object, schema: object, positive_documents: list<object>, negative_documents: list<object>} */
    public static function load(): object
    {
        return json_decode((string) file_get_contents(self::root().'/'.self::RELATIVE_PATH), false, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array<string, object{id: string, schema: mixed, document: mixed, expect: string}> by id */
    public static function keywordCases(): array
    {
        $file = json_decode((string) file_get_contents(self::root().'/'.self::KEYWORD_CASES_PATH), false, 512, JSON_THROW_ON_ERROR);

        return array_column($file->cases, null, 'id');
    }
}
