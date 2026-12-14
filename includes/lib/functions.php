<?php

include_once __DIR__ . '/security.php';
require_once __DIR__ . '/upload-origin.php';

/**
 * Formats a value in bytes to its appropriate prefix
 *
 * @param  mixed $bytes
 * @return string
 */
function formatBytes($bytes)
{
    if ($bytes > 0) {
        $i = floor(log($bytes) / log(1024));
        $sizes = array('B', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB');
        return sprintf('%.02F', round($bytes / pow(1024, $i), 1)) * 1 . ' ' . @$sizes[$i];
    } else {
        return '0 B';
    }
}

/* str_starts_with pollyfill */
if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        return (string)$needle !== '' && strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

/**
 * Redirects the user to a specified URL
 *
 * @param mixed $url
 * @return void
 */
function reDir($url)
{
    $destination = is_string($url) ? resolveStoredClipDestination($url) : null;
    if ($destination === null) {
        http_response_code(400);
        exit('Invalid redirect destination.');
    }

    header('X-Robots-Tag: noindex, nofollow, noarchive');
    if (!isSafeNavigationUri($destination)) {
        header('Content-Type: text/plain; charset=UTF-8');
        echo $destination;
        exit;
    }

    header('Location: ' . $destination, true, 302);
    exit;
}

/**
 * Returns the OS from the user agent string
 *
 * @return string
 */
function getOS()
{
    $userAgent = $GLOBALS['user_agent'] ?? $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (!is_string($userAgent)) {
        $userAgent = '';
    }

    $os_platform = "Unknown OS Platform";

    $os_array = array(
        '/windows nt 10/i' => 'Windows', // Windows 10
        '/windows nt 6.3/i' => 'Windows', // Windows 8.1
        '/windows nt 6.2/i' => 'Windows', // Windows 8.0
        '/windows nt 6.1/i' => 'Windows', // Windows 7
        '/windows nt 6.0/i' => 'Windows', // Windows Vista
        '/windows nt 5.2/i' => 'Windows', // Windows Server 2003/XP x64
        '/windows nt 5.1/i' => 'Windows', // Windows XP
        '/windows xp/i' => 'Windows', // Windows XP
        '/windows nt 5.0/i' => 'Windows', // Windows 2000
        '/windows me/i' => 'Windows', // Windows ME
        '/win98/i' => 'Windows', // Windows 98
        '/win95/i' => 'Windows', // Windows 95
        '/win16/i' => 'Windows', // Windows 3.11
        '/macintosh|mac os x/i' => 'Macos', // Mac OS X
        '/mac_powerpc/i' => 'Macos', // Mac OS 9
        '/linux/i' => 'Linux', // Linux
        '/ubuntu/i' => 'Ubuntu', // Ubuntu
        '/iphone/i' => 'iPhone', // iPhone
        '/ipod/i' => 'iPod', // iPod
        '/ipad/i' => 'iPad', // iPad
        '/android/i' => 'Android', // Android
        '/blackberry/i' => 'BlackBerry', // Blackberry
        '/webos/i' => 'Mobile' // Mobile
    );

    foreach ($os_array as $regex => $value)
        if (preg_match($regex, $userAgent))
            $os_platform = $value;

    return $os_platform;
}

/**
 * Get an array of various OS info
 *
 * @return array|null
 */
function getOSInformation()
{
    if (false == is_readable("/etc/os-release")) {
        return null;
    }

    $osInfo = file_get_contents('/etc/os-release');
    if (!is_string($osInfo)) {
        return null;
    }
    $listIds = preg_match_all('/.*=/', $osInfo, $matchListIds);
    $listIds    = $matchListIds[0];

    $listVal = preg_match_all('/=.*/', $osInfo, $matchListVal);
    $listVal = $matchListVal[0];

    array_walk($listIds, function (&$v) {
        $v = strtolower(str_replace('=', '', $v));
    });

    array_walk($listVal, function (&$v) {
        $v = preg_replace('/=|"/', '', $v);
    });

    return array_combine($listIds, $listVal);
}

/**
 * Returns the menu page key that should be marked as current for a request path.
 */
function currentMenuPage(string $requestUri, string $root): ?string
{
    $path = parse_url($requestUri, PHP_URL_PATH);
    if (!is_string($path)) {
        return null;
    }

    if ($root !== '') {
        if ($path !== $root && !str_starts_with($path, $root . '/')) {
            return null;
        }
        $path = substr($path, strlen($root));
    }

    $routes = [
        '' => 'clip',
        'set' => 'clip',
        'file' => 'file',
        'receive' => 'receive',
        'get' => 'receive',
        'about' => 'about',
        'admin' => 'admin',
    ];

    return $routes[trim($path, '/')] ?? null;
}

/**
 * How a retrieved clip is shown: its host and a short label without the
 * http(s) scheme or trailing slash, or the decoded file name for uploads.
 *
 * @return array{kind: 'link'|'file', host: string, label: string}
 */
function describeClipUrl(string $url): array
{
    $host = (string) parse_url($url, PHP_URL_HOST);
    $label = rtrim((string) preg_replace('#^https?://#i', '', $url), '/');

    if (publicFileKey($url, $_ENV) !== null) {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $fileName = rawurldecode(basename($path));
        if ($fileName !== '') {
            return ['kind' => 'file', 'host' => $host, 'label' => $fileName];
        }
    }

    return ['kind' => 'link', 'host' => $host, 'label' => $label];
}

/**
 * A URL's host with its port, like the browser's URL.host: lowercase, and
 * without the scheme's default port. Null if the URL has no host.
 */
function urlHost(string $url): ?string
{
    $parts = parse_url($url);
    if (!is_array($parts) || !isset($parts['host'])) {
        return null;
    }
    $defaultPort = ['http' => 80, 'https' => 443][strtolower($parts['scheme'] ?? '')] ?? null;
    $port = isset($parts['port']) && $parts['port'] !== $defaultPort ? ':' . $parts['port'] : '';
    return strtolower($parts['host']) . $port;
}

/**
 * The clip code in what was typed or pasted into the receive field: spaces are
 * dropped, and a link to this site such as interclip.app/x7Kq2 gives its last
 * path part. Links elsewhere are left as they are. The result still needs
 * isValidClipCode().
 */
function clipCodeFromInput(string $input): string
{
    $input = (string) preg_replace('/\s+/u', '', $input);
    if (!str_contains($input, '/')) {
        return $input;
    }

    $url = preg_match('#\A[a-z][a-z\d+.-]*://#i', $input) === 1 ? $input : 'https://' . $input;
    $host = urlHost($url);
    if ($host === null || $host !== urlHost((string) ($_ENV['APP_URL'] ?? ''))) {
        return $input;
    }

    $path = (string) parse_url($url, PHP_URL_PATH);
    $parts = explode('/', rtrim($path, '/'));
    return (string) end($parts);
}

/**
 * Adds https:// when the input starts with a host (name.tld, localhost or an
 * IP, optionally with a port), so "youtu.be/x" works. Anything else is left
 * for URL validation to accept or reject.
 */
function withDefaultScheme(string $input): string
{
    $input = trim($input);
    $host = '#^(?:localhost|(?:[a-z0-9-]+\.)+[a-z0-9-]+)(?::\d+)?(?:[/?\#]|$)#i';

    return preg_match($host, $input) === 1 ? 'https://' . $input : $input;
}

/**
 * The message under the receive field for a failed lookup, as HTML. Empty when
 * nothing went wrong.
 */
function receiveFormError(string $reason, string $code, int $retryAfter = 0): string
{
    return match ($reason) {
        'busy' => 'Too many lookups in a short time. Try again in ' . $retryAfter
            . ($retryAfter === 1 ? ' second.' : ' seconds.'),
        'unavailable' => 'Codes can’t be looked up right now. Try again in a moment.',
        'missing' => 'Enter the 5-character code.',
        'invalid' => 'Codes are 5 letters or digits.',
        'missing-clip' => 'No clip found for <b class="mono">' . escapeHtml($code)
            . '</b>. Check the characters. Codes expire after 48 hours.',
        'expired' => 'This page was open for a while, so nothing was looked up. Press <b>Retrieve</b> again.',
        default => '',
    };
}

/**
 * How the receive form answers a code that found no clip: the status, the
 * receiveFormError() reason and the seconds to wait. $limited is the rate
 * limiter's [status, retryAfter] when it stopped the lookup.
 *
 * @param array{int, int}|null $limited
 * @return array{status: int, reason: string, retryAfter: int}
 */
function clipMissResponse(?array $limited): array
{
    if ($limited === null) {
        return ['status' => 404, 'reason' => 'missing-clip', 'retryAfter' => 0];
    }

    [$status, $retryAfter] = $limited;
    return ['status' => $status, 'reason' => $status === 429 ? 'busy' : 'unavailable', 'retryAfter' => $retryAfter];
}

/**
 * Whether this view of /new/CODE is the first since /set created the clip, so
 * the page adds it to recent clips only once. Clears the flag /set left.
 */
function isFirstViewOfNewClip(array &$session, string $code): bool
{
    $justCreated = ($session['new-clip'] ?? null) === $code;
    unset($session['new-clip']);
    return $justCreated;
}

/**
 * How long a clip has left, for its result page. Times are Unix microseconds.
 */
function clipExpiryText(?int $expiresAt, int $now): string
{
    if ($expiresAt === null) {
        return 'Does not expire';
    }

    // Expired rows are cleaned up hourly, so a lookup racing the expiry or a
    // clock drift between PHP and the database can still land here.
    if ($expiresAt <= $now) {
        return 'Expired';
    }

    $minutes = max(1, (int) round(($expiresAt - $now) / 60_000_000));
    if ($minutes < 60) {
        return 'Expires in ' . $minutes . ($minutes === 1 ? ' minute' : ' minutes');
    }

    $hours = (int) round(($expiresAt - $now) / 3_600_000_000);
    return 'Expires in ' . $hours . ($hours === 1 ? ' hour' : ' hours');
}

/** The message shown under the link field when creating a clip fails (HTML). */
function clipFormError(string $reason, int $retryAfter = 0): string
{
    return match ($reason) {
        'missing' => 'Paste a link first.',
        'not-link' => 'That doesn’t look like a link.',
        'expired' => 'This page was open for a while, so nothing was saved. Press <b>Create clip</b> again.',
        'busy' => 'Too many clips in a short time. Try again in '
            . $retryAfter . ($retryAfter === 1 ? ' second.' : ' seconds.'),
        default => 'Couldn’t save your link. It’s still in the box, so try again.',
    };
}

/**
 * Title and one-line explanation for an error page.
 *
 * @return array{0: string, 1: string}
 */
function errorPageCopy(int $status): array
{
    [$title, $message] = match ($status) {
        400 => ['Bad request', 'The request couldn’t be understood.'],
        401 => ['Sign-in failed', 'That sign-in didn’t work.'],
        403 => ['Access denied', 'You don’t have access to this page.'],
        404 => ['Page not found', 'Nothing lives at this address.'],
        405 => ['Method not allowed', 'This page can’t handle that kind of request.'],
        408 => ['Request timed out', 'The server waited too long for the request.'],
        414 => ['Address too long', 'The address is longer than the server accepts.'],
        500 => ['Something went wrong', 'The server ran into an unexpected problem.'],
        502 => ['Bad gateway', 'An upstream server sent an invalid response.'],
        504 => ['Gateway timeout', 'An upstream server took too long to respond.'],
        default => ['Something went wrong', 'An unexpected error occurred.'],
    };

    return [$title, "$message Error $status."];
}
