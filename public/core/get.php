<?php
include_once 'includes/lib/init.php';
include_once 'includes/lib/headers.php';
include_once 'includes/anti-csrf.php';
include_once 'includes/lib/functions.php';
include_once 'includes/lib/upload.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
$user_code = isset($_POST['clip_code']) && is_string($_POST['clip_code']) ? clipCodeFromInput($_POST['clip_code']) : '';
$lookupError = '';
$retryAfter = 0;
$url = null;
if (!validateCsrfToken(csrfTokenFromRequest())) {
  // The form is shown again with a fresh token and the code kept.
  $lookupError = 'expired';
  http_response_code(403);
} elseif ($user_code === '') {
  $lookupError = 'missing';
  http_response_code(400);
} elseif (!isValidClipCode($user_code)) {
  $lookupError = 'invalid';
  http_response_code(400);
} else {
  include_once "includes/components/get.php";
  [$url, $limited] = withRateLimitCaught(fn () => lookupClipUrl($user_code));
  if ($limited !== null) {
    // The limiter has set the status and Retry-After header.
    [$status, $retryAfter] = $limited;
    $lookupError = $status === 429 ? 'busy' : 'unavailable';
  } elseif ($url === null) {
    $lookupError = 'missing-clip';
    http_response_code(404);
  }
}

$receiveCode = $user_code;
$receiveError = receiveFormError($lookupError, $user_code, $retryAfter);
$clip = $url !== null ? describeClipUrl($url) : null;

// Text form clips are shown inline. Any storage problem falls back to the file card.
$textClip = null;
$textKey = $url !== null ? textClipObjectKey($url) : null;
if ($textKey !== null) {
  try {
    $textClip = createUploadStorage($_ENV)->readTextPreview($textKey);
    $clip['kind'] = 'text';
  } catch (Throwable) {
    $textClip = null;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php
  include_once "includes/header.php";
  $stylesheet = $clip !== null ? 'get' : 'receive';
  ?>
  <title><?php echo $clip !== null ? 'Your ' . $clip['kind'] : 'Receive a clip' ?> | Interclip</title>

  <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/<?php echo $stylesheet ?>.css?v=<?php echo filemtime(ROOT_DIR . "/css/$stylesheet.css"); ?>">
</head>

<body>
  <a class="skip-link" href="#maincontent">Skip to main</a>

  <?php
  include_once "includes/menu.php";
  ?>

  <main id="maincontent" class="page rise">
    <?php if ($clip !== null) : ?>
      <div class="page-intro">
        <h1>Here is your <?php echo $clip['kind'] ?></h1>
        <p>Saved under the code <span class="mono retrieved-code"><?php echo escapeHtml($user_code) ?></span></p>
      </div>
      <?php if ($textClip !== null) : ?>
        <?php include "includes/components/html/text-clip.php"; ?>
      <?php else : ?>
      <div class="card retrieved-card">
        <div class="retrieved-target">
          <span class="retrieved-icon">
            <?php if ($clip['kind'] === 'file') : ?>
              <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H6v18h12V7z M14 3v4h4"/></svg>
            <?php else : ?>
              <svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
            <?php endif; ?>
          </span>
          <div class="retrieved-text">
            <?php if ($clip['host'] !== '') : ?>
              <div class="retrieved-host"><?php echo escapeHtml($clip['host']) ?></div>
            <?php endif; ?>
            <?php if (isSafeNavigationUri($url)) : ?>
              <a class="retrieved-label" href="<?php echo escapeHtml($url) ?>"><?php echo escapeHtml($clip['label']) ?></a>
            <?php else : ?>
              <span class="retrieved-label"><?php echo escapeHtml($clip['label']) ?></span>
            <?php endif; ?>
          </div>
        </div>
        <div class="retrieved-actions">
          <?php if (isSafeNavigationUri($url)) : ?>
            <a class="button button--primary button--large" href="<?php echo escapeHtml($url) ?>">
              <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6 M20 4l-9 9 M19 14v6H4V5h6"/></svg>
              <?php echo $clip['kind'] === 'file' ? 'Download file' : 'Open link' ?>
            </a>
          <?php endif; ?>
          <button type="button" class="button button--large js-only" data-copy="<?php echo escapeHtml($url) ?>">
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9h10v11H9z M5 15V4h10"/></svg>
            Copy link
          </button>
        </div>
      </div>
      <?php endif; ?>
      <p class="page-note"><a href="<?php echo ROOT ?>/receive">Receive another clip</a></p>
    <?php else : ?>
      <div class="page-intro">
        <h1>Receive a clip</h1>
        <p>Type or paste the 5-character code.</p>
      </div>
      <?php include "includes/components/html/receive-form.php"; ?>
    <?php endif; ?>
  </main>
  <?php if ($clip !== null) : ?>
    <script data-cfasync="false" src="<?php echo ROOT ?>/out/get.js"></script>
  <?php endif; ?>
</body>

</html>
