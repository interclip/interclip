<?php

it('fills the link box from ?link= so an uploaded file can get its code later', function (array $query, string $expected) {
    expect(prefilledClipInput($query))->toBe($expected);
})->with([
    'file link' => [['link' => 'https://files.interclip.app/fn0a/a.zip'], 'https://files.interclip.app/fn0a/a.zip'],
    'spaces' => [['link' => '  https://example.com  '], 'https://example.com'],
    'nothing' => [[], ''],
    'not a string' => [['link' => ['x']], ''],
]);

it('keeps the prefill within the field length', function () {
    expect(strlen(prefilledClipInput(['link' => str_repeat('a', 5000)])))->toBe(2048);
});
