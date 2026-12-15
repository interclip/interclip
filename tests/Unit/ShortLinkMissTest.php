<?php

it('shows Code not found on the receive form when a code has no clip', function () {
    expect(clipMissResponse(null))->toBe(['status' => 404, 'reason' => 'missing-clip', 'retryAfter' => 0]);
});

it('passes on the rate limiter status when it stopped the lookup', function (array $limited, array $expected) {
    expect(clipMissResponse($limited))->toBe($expected);
})->with([
    'too many lookups' => [[429, 7], ['status' => 429, 'reason' => 'busy', 'retryAfter' => 7]],
    'limiter unavailable' => [[503, 30], ['status' => 503, 'reason' => 'unavailable', 'retryAfter' => 30]],
]);
