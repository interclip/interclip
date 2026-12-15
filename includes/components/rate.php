<?php

include_once __DIR__ . '/redis.php';
include_once __DIR__ . '/../lib/security.php';

/**
 * Lets a page render its own response when a limit is hit. The handler gets
 * the status and Retry-After seconds and must not return.
 */
function onRateLimited(?callable $handler): void
{
    $GLOBALS['rateLimitHandler'] = $handler;
}

/**
 * Runs $work and returns [result, null], or [null, [status, retryAfter]] when it
 * hits a rate limit, so the page can explain the wait instead of exiting.
 *
 * @return array{0: mixed, 1: array{0: int, 1: int}|null}
 */
function withRateLimitCaught(callable $work): array
{
    $limited = null;
    onRateLimited(function (int $status, int $retryAfter) use (&$limited): never {
        $limited = [$status, $retryAfter];
        throw new RuntimeException('Rate limited.');
    });

    try {
        return [$work(), null];
    } catch (RuntimeException $exception) {
        if ($limited === null) {
            throw $exception;
        }
        return [null, $limited];
    } finally {
        onRateLimited(null);
    }
}

function abortRateLimitedRequest(int $status, int $retryAfter, string $message): never
{
    $retryAfter = max(1, $retryAfter);
    http_response_code($status);
    header('Retry-After: ' . $retryAfter);

    $handler = $GLOBALS['rateLimitHandler'] ?? null;
    if ($handler !== null) {
        $handler($status, $retryAfter);
        exit;
    }

    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $apiPrefix = (ROOT === '' ? '' : ROOT) . '/api/';
    if (is_string($path) && str_starts_with($path, $apiPrefix)) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['status' => 'error', 'result' => $message], JSON_UNESCAPED_SLASHES);
    } else {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $message;
    }

    exit;
}

function enforceRateLimit(string $scope, int $maximumHits, int $windowSeconds): bool
{
    if (preg_match('/\A[a-z0-9-]{1,32}\z/D', $scope) !== 1) {
        throw new InvalidArgumentException('Invalid rate-limit scope.');
    }

    $windowSeconds = max(1, $windowSeconds);
    $maximumHits = max(1, $maximumHits);

    if (!redisIsAvailable()) {
        if (filter_var($_ENV['RATE_LIMIT_FAIL_CLOSED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            abortRateLimitedRequest(503, 30, 'service unavailable');
        }

        return false;
    }

    $ipHashKey = $_ENV['IP_HASH_KEY'] ?? '';
    $hashedIP = hash_hmac('sha256', clientIp(), (string) $ipHashKey);
    $count = ipHit($hashedIP, $windowSeconds, $scope);

    if ($count === null) {
        if (filter_var($_ENV['RATE_LIMIT_FAIL_CLOSED'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            abortRateLimitedRequest(503, $windowSeconds, 'service unavailable');
        }

        return false;
    }

    if ($count > $maximumHits) {
        abortRateLimitedRequest(429, $windowSeconds, 'rate limited');
    }

    return true;
}

function noteLimit(): bool
{
    return enforceRateLimit(
        'clip-create',
        (int) ($_ENV['CLIP_RATE_LIMIT'] ?? 15),
        (int) ($_ENV['CLIP_RATE_WINDOW'] ?? 30)
    );
}

function enforceClipLookupRateLimit(): bool
{
    return enforceRateLimit(
        'clip-read',
        (int) ($_ENV['CLIP_READ_RATE_LIMIT'] ?? 30),
        (int) ($_ENV['CLIP_READ_RATE_WINDOW'] ?? 60)
    );
}
