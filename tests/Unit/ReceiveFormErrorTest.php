<?php

it('explains each way receiving a clip can fail', function (string $reason, string $expected) {
    expect(receiveFormError($reason, 'x7Kq2'))->toBe($expected);
})->with([
    'nothing typed' => ['missing', 'Enter the 5-character code.'],
    'not a code' => ['invalid', 'Codes are 5 letters or digits.'],
    'no such clip' => ['missing-clip', 'No clip found for <b class="mono">x7Kq2</b>. Check the characters. Codes expire after 48 hours.'],
    'expired page' => ['expired', 'This page was open for a while, so nothing was looked up. Press <b>Retrieve</b> again.'],
    'no problem' => ['', ''],
]);

it('escapes the code it repeats back', function () {
    expect(receiveFormError('missing-clip', '<i>'))->toContain('<b class="mono">&lt;i&gt;</b>');
});

it('says how long to wait when lookups are rate limited', function () {
    expect(receiveFormError('busy', 'x7Kq2', 60))->toBe('Too many lookups in a short time. Try again in 60 seconds.')
        ->and(receiveFormError('busy', 'x7Kq2', 1))->toBe('Too many lookups in a short time. Try again in 1 second.')
        ->and(receiveFormError('unavailable', 'x7Kq2'))->toBe('Codes can’t be looked up right now. Try again in a moment.');
});
