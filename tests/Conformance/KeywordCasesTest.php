<?php

declare(strict_types=1);

use ParticleAcademy\FancySchema\FancySchema;
use ParticleAcademy\FancySchema\Limits;
use ParticleAcademy\FancySchema\SchemaException;
use ParticleAcademy\FancySchema\Tests\Support\Corpus;

/*
 * Cases shared with the JS package: anyOf, exclusiveMinimum, exclusiveMaximum
 * and x- annotations. Read in place from fancy-schema's checkout
 * (Support/Corpus.php), where the JS suite runs the same rows. `expect` is
 * written by hand from the specification, not from either implementation; the
 * fixture's README says how to read a row.
 */

/**
 * The only rows this package is allowed to answer differently. Pinned here, so
 * a new difference cannot be excused by editing the fixture alone.
 */
const PHP_KNOWN_DIFFERENCES = [
    'xmax-past-2p63-under',
    'const-past-2p63-same',
    'const-past-2p63-neighbour-under-not',
];

test('the shared keyword cases hold what this suite believes they hold', function () {
    $cases = Corpus::keywordCases();
    $ids = array_map(fn ($c) => $c->id, $cases);
    expect(array_unique($ids))->toHaveCount(count($cases));

    $expects = array_map(fn ($c) => $c->expect, $cases);
    expect($expects)->toContain('valid')->toContain('invalid')->toContain('refused');
    expect(array_diff($expects, ['valid', 'invalid', 'refused']))->toBe([]);
    expect(array_filter($cases, fn ($c) => isset($c->limited)))->not->toBe([]);

    $known = array_values(array_filter($cases, fn ($c) => isset($c->known->php)));
    expect(array_map(fn ($c) => $c->id, $known))->toBe(PHP_KNOWN_DIFFERENCES);
    foreach ($known as $c) {
        expect($c->known->php->gives)->not->toBe($c->expect);
    }
});

test('shared keyword case', function (string $id) {
    $c = Corpus::keywordCases()[$id];
    try {
        $got = FancySchema::validate($c->schema, $c->document)->valid ? 'valid' : 'invalid';
    } catch (SchemaException) {
        $got = 'refused';
    }
    expect($got)->toBe($c->known->php->gives ?? $c->expect);

    if (isset($c->limited)) {
        $r = FancySchema::compile($c->schema, new Limits(maxSteps: $c->limited->maxSteps))->validate($c->document);
        expect($r->valid)->toBeFalse('running out of budget passed the document');
        expect($r->errors)->toHaveCount(1);
        expect($r->errors[0]->code)->toBe($c->limited->code);
    }
})->with(fn () => array_keys(Corpus::keywordCases()));
