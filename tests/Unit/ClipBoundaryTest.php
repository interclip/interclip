<?php

require_once dirname(__DIR__, 2) . '/includes/components/new.php';
require_once dirname(__DIR__, 2) . '/includes/components/get.php';

it('rejects a malformed URI before opening the database', function () {
    $previousAvailability = $GLOBALS['redisAvailable'];

    try {
        $GLOBALS['redisAvailable'] = false;

        expect(createClip('/relative/path'))->toBe([null, 'invalid URL specified'])
            ->and(createClip(['https://example.com']))->toBe([null, 'invalid URL specified']);
    } finally {
        $GLOBALS['redisAvailable'] = $previousAvailability;
    }
});

it('does not treat arbitrary cache keys as clip codes', function () {
    $previousAvailability = $GLOBALS['redisAvailable'];

    try {
        $GLOBALS['redisAvailable'] = false;

        expect(lookupClipUrl('contributors'))->toBeNull()
            ->and(lookupClip('contributors'))->toBeNull();
    } finally {
        $GLOBALS['redisAvailable'] = $previousAvailability;
    }
});

it('derives bounded distinct database locks from normalized URIs', function () {
    $firstLock = clipUriLockName('https://example.com/path');
    $secondLock = clipUriLockName('https://example.com/Path');

    expect($firstLock)->toStartWith('interclip:clip:')
        ->and(strlen($firstLock))->toBeLessThanOrEqual(64)
        ->and($secondLock)->not()->toBe($firstLock);
});

it('turns a stored clip row into its link and expiry', function () {
    $url = 'https://example.com/a';

    expect(clipFromRow(['url' => $url, 'expires_at' => '2030-01-01 00:00:00.000000']))
        ->toBe(['url' => resolveStoredClipDestination($url), 'expiresAt' => 1_893_456_000_000_000])
        ->and(clipFromRow(['url' => $url, 'expires_at' => null]))
        ->toBe(['url' => resolveStoredClipDestination($url), 'expiresAt' => null]);
});

it('rejects stored clip rows it cannot trust', function (mixed $row) {
    expect(clipFromRow($row))->toBeNull();
})->with([
    'no row' => [null],
    'no url' => [['expires_at' => null]],
    'no expiry column' => [['url' => 'https://example.com']],
    'url not text' => [['url' => 5, 'expires_at' => null]],
    'expiry not text' => [['url' => 'https://example.com', 'expires_at' => 5]],
    'empty url' => [['url' => '', 'expires_at' => null]],
    'malformed expiry' => [['url' => 'https://example.com', 'expires_at' => 'tomorrow']],
]);
