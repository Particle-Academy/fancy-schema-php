<?php

declare(strict_types=1);

/*
 * Numbers a float cannot hold exactly. The verdicts shared with the JS package
 * are in its keyword cases (tests/Conformance); these are the PHP side: the
 * code, and the line between an exact int and a float that may be rounded.
 */

test('two equal numbers are undecidable when either is a float past 2^53', function (string $schema, string $document) {
    $keyword = array_key_first((array) j($schema));
    $errors = bad(j($schema), j($document));
    expect($errors)->toHaveCount(1);
    expect($errors[0]->code)->toBe('number_not_exact');
    expect($errors[0]->keyword)->toBe($keyword);
    expect($errors[0]->schemaPath)->toBe('#/'.$keyword);
})->with([
    'float document at an int bound' => ['{"maximum":9007199254740992}', '9007199254740992.0'],
    'int document at a float bound' => ['{"maximum":9007199254740992.0}', '9007199254740992'],
    'minimum' => ['{"minimum":9007199254740992.0}', '9007199254740992'],
    'exclusiveMinimum' => ['{"exclusiveMinimum":9007199254740992.0}', '9007199254740992'],
    'exclusiveMaximum' => ['{"exclusiveMaximum":9007199254740992.0}', '9007199254740992'],
    'negative' => ['{"minimum":-9007199254740992.0}', '-9007199254740992'],
    'const' => ['{"const":18446744073709551615}', '18446744073709551616'],
    'const in a list' => ['{"const":[18446744073709551615,1]}', '[18446744073709551616,1]'],
    'const in an object' => ['{"const":{"a":18446744073709551615,"b":1}}', '{"a":18446744073709551616,"b":1}'],
    'enum' => ['{"enum":["a",18446744073709551615]}', '18446744073709551616'],
]);

test('an undecidable number is invalid under not and in a branch', function () {
    foreach (['{"not":{"const":18446744073709551615}}', '{"anyOf":[{"const":18446744073709551615},true]}', '{"oneOf":[{"maximum":18446744073709551615},true]}'] as $schema) {
        expect(bad(j($schema), j('18446744073709551616'))[0]->code)->toBe('number_not_exact');
    }
});

test('a certain mismatch beside an undecidable number is a plain mismatch', function () {
    expect(bad(j('{"const":[18446744073709551615,1]}'), j('[18446744073709551616,2]'))[0]->code)->toBe('const_mismatch');
    expect(bad(j('{"const":{"a":18446744073709551615,"b":1}}'), j('{"a":18446744073709551616,"b":2}'))[0]->code)->toBe('const_mismatch');
});

test('integers are exact all the way to 2^63', function () {
    ok(j('{"const":9223372036854775807}'), j('9223372036854775807'));
    ok(j('{"maximum":9223372036854775807,"minimum":9223372036854775807}'), j('9223372036854775807'));
    ok(j('{"enum":[-9223372036854775808]}'), j('-9223372036854775808'));
    bad(j('{"const":9223372036854775807}'), j('9223372036854775806'));
});

test('an integer that differs from a float past 2^53 is a certain mismatch', function () {
    expect(bad(j('{"const":9007199254740992.0}'), j('9007199254740993'))[0]->code)->toBe('const_mismatch');
    ok(j('{"not":{"const":9007199254740992.0}}'), j('9007199254740993'));
    ok(j('{"not":{"maximum":9007199254740992.0}}'), j('9007199254740993'));
});

test('an exact enum match counts even after an undecidable one', function () {
    ok(j('{"enum":[9007199254740992.0,9007199254740992]}'), j('9007199254740992'));
});

test('numbers that differ are still ordered past 2^63', function () {
    ok(j('{"maximum":18446744073709551616}'), j('10000000000000000000'));
    expect(bad(j('{"maximum":10000000000000000000}'), j('18446744073709551616'))[0]->code)->toBe('number_above_maximum');
});

test('a float under 2^53 is exact', function () {
    ok(j('{"const":9007199254740991.0}'), j('9007199254740991'));
    ok(j('{"maximum":5.0}'), 5);
});
