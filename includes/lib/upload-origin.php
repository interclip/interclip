<?php

/** The local Compose stack shares a loopback endpoint between PHP and the browser. */
function uploadOrigin(array $env): ?string
{
    $host = strtolower(trim((string) ($env['FILES_UPLOAD_HOST'] ?? '')));
    if (($env['ENVIRONMENT'] ?? '') === 'development'
        && preg_match('/\A127\.0\.0\.1:([1-9][0-9]{0,4})\z/', $host, $port)
        && (int) $port[1] <= 65535) {
        return 'http://' . $host;
    }

    if (!str_contains($host, '.') || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
        return null;
    }
    return 'https://' . $host;
}

function publicFilesBase(array $env): string
{
    $origin = uploadOrigin($env);
    if ($origin !== null && str_starts_with($origin, 'http://')) {
        return $origin . '/' . rawurlencode($env['FILES_BUCKET']);
    }
    return 'https://files.interclip.app';
}

/** The storage key in a public file URL, still URL-encoded, or null for any other URL. */
function publicFileKey(string $url, array $env): ?string
{
    $prefix = publicFilesBase($env) . '/';
    return str_starts_with($url, $prefix) ? substr($url, strlen($prefix)) : null;
}
