<?php

include_once __DIR__ . '/redis.php';
include_once __DIR__ . '/rate.php';
include_once __DIR__ . '/../lib/database.php';
include_once __DIR__ . '/../lib/security.php';

/**
 * Resolve an unexpired clip destination from Redis or MySQL.
 */
function lookupClipUrl(string $code): ?string
{
    return lookupClip($code)['url'] ?? null;
}

/**
 * A clip's link and expiry (Unix microseconds, or null for clips that never
 * expire) from its database row, or null if the row is not a valid clip.
 *
 * @return array{url: string, expiresAt: int|null}|null
 */
function clipFromRow(mixed $row): ?array
{
    if (!is_array($row) || !is_string($row['url'] ?? null) || !array_key_exists('expires_at', $row)) {
        return null;
    }

    $expiresAt = null;
    if ($row['expires_at'] !== null) {
        $expiresAt = is_string($row['expires_at']) ? clipExpiryMicroseconds($row['expires_at']) : null;
        if ($expiresAt === null) {
            return null;
        }
    }

    $url = resolveStoredClipDestination($row['url']);

    return $url === null ? null : ['url' => $url, 'expiresAt' => $expiresAt];
}

/**
 * Resolve an unexpired clip from Redis or MySQL, with its expiry in Unix
 * microseconds (null for old clips that never expire).
 *
 * @return array{url: string, expiresAt: int|null}|null
 */
function lookupClip(string $code): ?array
{
    $lookupCode = normalizeClipCode($code);
    if ($lookupCode === null) {
        return null;
    }

    // Five-character public codes are enumerable, so reject excessive guesses
    // before checking either the clip cache or database.
    enforceClipLookupRateLimit();

    $cached = getClipRecordRedis($lookupCode);
    if ($cached !== null) {
        return $cached;
    }

    $clipConnection = null;

    try {
        $clipConnection = openDatabaseConnection();
        $statement = $clipConnection->prepare(
            'SELECT url, expires_at FROM userurl'
            . ' WHERE usr = ?'
            . ' AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP(6))'
            . ' ORDER BY id ASC LIMIT 1'
        );
        $statement->bind_param('s', $lookupCode);
        $statement->execute();
        $result = $statement->get_result();
        $clip = clipFromRow($result->fetch_assoc());
        $statement->close();

        // Clips that never expire are not cached.
        $expiresAt = $clip['expiresAt'] ?? null;
        if ($expiresAt !== null) {
            storeClipRedis($lookupCode, $clip['url'], $expiresAt);
        }

        return $clip;
    } catch (Throwable $exception) {
        error_log('Clip lookup failed: ' . $exception->getMessage());

        return null;
    } finally {
        if ($clipConnection instanceof mysqli) {
            $clipConnection->close();
        }
    }
}
