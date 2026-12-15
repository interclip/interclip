<?php

require_once dirname(__DIR__, 2) . '/includes/components/rate.php';

afterEach(fn () => onRateLimited(null));

it('lets a page render its own response when a rate limit is hit', function () {
    onRateLimited(function (int $status, int $retryAfter) {
        throw new RuntimeException("handled $status after $retryAfter");
    });

    expect(fn () => abortRateLimitedRequest(429, 30, 'rate limited'))
        ->toThrow(RuntimeException::class, 'handled 429 after 30');
});

it('never tells the page to wait less than a second', function () {
    onRateLimited(function (int $status, int $retryAfter) {
        throw new RuntimeException("after $retryAfter");
    });

    expect(fn () => abortRateLimitedRequest(503, 0, 'service unavailable'))
        ->toThrow(RuntimeException::class, 'after 1');
});

it('returns a hit limit to the caller instead of ending the request', function () {
    [$result, $limited] = withRateLimitCaught(function () {
        abortRateLimitedRequest(429, 30, 'rate limited');
    });

    expect($result)->toBeNull()
        ->and($limited)->toBe([429, 30]);
});

it('passes the result through when no limit is hit', function () {
    expect(withRateLimitCaught(fn () => 'https://example.com'))
        ->toBe(['https://example.com', null]);
});

it('removes its handler afterwards', function () {
    withRateLimitCaught(fn () => null);

    expect($GLOBALS['rateLimitHandler'] ?? null)->toBeNull();
});
