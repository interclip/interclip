<?php

it('explains each way creating a clip can fail', function (string $reason, string $expected) {
    expect(clipFormError($reason))->toBe($expected);
})->with([
    'nothing typed' => ['missing', 'Paste a link first.'],
    'not a link' => ['not-link', 'That doesn’t look like a link.'],
    'save failed' => ['save-failed', 'Couldn’t save your link. It’s still in the box, so try again.'],
    'expired page' => ['expired', 'This page was open for a while, so nothing was saved. Press <b>Create clip</b> again.'],
    'unknown reason' => ['something-else', 'Couldn’t save your link. It’s still in the box, so try again.'],
]);

it('says how long to wait when rate limited', function () {
    expect(clipFormError('busy', 30))->toBe('Too many clips in a short time. Try again in 30 seconds.')
        ->and(clipFormError('busy', 1))->toBe('Too many clips in a short time. Try again in 1 second.');
});
