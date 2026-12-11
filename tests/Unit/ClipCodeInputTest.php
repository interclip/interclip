<?php

it('finds the clip code in what was typed or pasted', function (string $input, string $expected) {
    expect(clipCodeFromInput($input))->toBe($expected);
})->with([
    'plain code' => ['x7Kq2', 'x7Kq2'],
    'leading space' => [' x7Kq2', 'x7Kq2'],
    'spaces and newline' => ["  x7Kq2\n", 'x7Kq2'],
    'full link' => ['https://interclip.app/x7Kq2', 'x7Kq2'],
    'link without scheme' => ['interclip.app/x7Kq2', 'x7Kq2'],
    'trailing slash' => ['https://interclip.app/x7Kq2/', 'x7Kq2'],
    'query and fragment' => ['https://interclip.app/x7Kq2?ref=qr#top', 'x7Kq2'],
    'empty' => ['   ', ''],
]);

it('leaves other input for validation to reject', function (string $input) {
    expect(isValidClipCode(clipCodeFromInput($input)))->toBeFalse();
})->with([
    'too long' => ['x7Kq2x'],
    'link to a page' => ['https://interclip.app/about'],
    'symbols' => ['x7-q2'],
]);
