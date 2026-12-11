<?php
include_once 'includes/lib/init.php';
include_once 'includes/lib/headers.php';
include_once 'includes/anti-csrf.php';
include_once 'includes/lib/qrcode.php';
include_once 'includes/lib/functions.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');

$url = isset($_POST['input']) && is_string($_POST['input']) ? $_POST['input'] : null;
$usr = null;
$err = '';

// Failures re-render the home page with the input kept and a message under it.
$clipInput = $url ?? '';
$clipFailure = null;
$clipRetryAfter = 0;

if (!validateCsrfToken(csrfTokenFromRequest())) {
  $clipFailure = 'expired';
  http_response_code(403);
} elseif ($url === null || trim($url) === '') {
  $clipFailure = 'missing';
  http_response_code(400);
} else {
  include_once "includes/components/new.php";
  $url = withDefaultScheme($url);
  $rateLimit = null;
  onRateLimited(function (int $status, int $retryAfter) use (&$rateLimit): never {
    $rateLimit = [$status, $retryAfter];
    throw new RuntimeException('Rate limited.');
  });
  try {
    [$usr, $err] = createClip($url);
  } catch (RuntimeException $exception) {
    if ($rateLimit === null) {
      throw $exception;
    }
    [$status, $clipRetryAfter] = $rateLimit;
    $clipFailure = $status === 429 ? 'busy' : 'save-failed';
  }
  onRateLimited(null);
  if ($clipFailure === null && ($err !== '' || $usr === null)) {
    $clipFailure = $err === 'invalid URL specified' ? 'not-link' : 'save-failed';
    http_response_code($clipFailure === 'not-link' ? 400 : 503);
  }
}

if ($clipFailure !== null) {
  include ROOT_DIR . '/public/index.php';
  exit;
}
// Saved: show it at its own address, so reloading does not resubmit the form.
// The result page adds it to recent clips only on this first view.
$_SESSION['new-clip'] = $usr;
header('Location: ' . ROOT . '/new/' . rawurlencode($usr), true, 303);
exit;
