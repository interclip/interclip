<?php

const NOW = 1_800_000_000_000_000;
const HOUR = 3_600_000_000;

it('says when a clip expires on its result page', function (?int $expiresAt, string $expected) {
    expect(clipExpiryText($expiresAt, NOW))->toBe($expected);
})->with([
    'fresh clip' => [NOW + 48 * HOUR - 2_000_000, 'Expires in 48 hours'],
    'a day later' => [NOW + 24 * HOUR + 10 * 60_000_000, 'Expires in 24 hours'],
    'rounds to the nearest hour' => [NOW + (int) (31.6 * HOUR), 'Expires in 32 hours'],
    'one hour' => [NOW + HOUR, 'Expires in 1 hour'],
    'minutes' => [NOW + 25 * 60_000_000, 'Expires in 25 minutes'],
    'one minute' => [NOW + 61_000_000, 'Expires in 1 minute'],
    'seconds left' => [NOW + 5_000_000, 'Expires in 1 minute'],
    'just expired' => [NOW, 'Expired'],
    'past expiry' => [NOW - 5 * 60_000_000, 'Expired'],
    'never' => [null, 'Does not expire'],
]);
