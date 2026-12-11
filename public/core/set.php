<?php
include_once 'includes/lib/init.php';
include_once 'includes/lib/headers.php';
include_once 'includes/anti-csrf.php';
include_once 'includes/lib/qrcode.php';
include_once 'includes/lib/functions.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
validate();

$url = isset($_POST['input']) && is_string($_POST['input']) ? $_POST['input'] : null;
$usr = null;
$err = '';
if ($url === null) {
  http_response_code(400);
} else {
  include_once "includes/components/new.php";
  $url = withDefaultScheme($url);
  [$usr, $err] = createClip($url);
  if ($err !== '' || $usr === null) {
    http_response_code($err === 'invalid URL specified' ? 400 : 503);
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php
  include_once "includes/header.php";
  ?>
  <title>New clip | Interclip</title>

  <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/new.css?v=<?php echo filemtime(ROOT_DIR . '/css/new.css'); ?>">
</head>

<body>
  <a class="skip-link" href="#maincontent">Skip to main</a>
  <?php
  include_once "includes/menu.php";
  ?>

  <main id="maincontent" class="page rise">
    <?php if ($url !== null && $err === '') : ?>
      <?php $clipLink = rtrim((string) $_ENV['APP_URL'], '/') . ROOT . '/' . $usr; ?>
      <h1 class="visually-hidden">Your clip is ready</h1>
      <div class="card created-card">
        <div class="created-details">
          <div class="created-status">
            <span class="created-check">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"></path></svg>
            </span>
            Clip saved
          </div>
          <p class="created-url"><?php echo escapeHtml($url) ?></p>
          <p class="created-code mono" aria-label="Clip code <?php echo escapeHtml(implode(' ', str_split($usr))) ?>"><?php echo escapeHtml($usr) ?></p>
          <div class="created-actions js-only">
            <button type="button" class="button button--primary button--large" data-copy="<?php echo escapeHtml($usr) ?>">
              <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9h10v11H9z M5 15V4h10"></path></svg>
              Copy code
            </button>
            <button type="button" class="button button--large" data-copy="<?php echo escapeHtml($clipLink) ?>">
              <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9h10v11H9z M5 15V4h10"></path></svg>
              Copy link
            </button>
          </div>
        </div>
        <figure class="created-qr">
          <div class="created-qr-frame"><?php echo renderClipQrCode($clipLink); ?></div>
          <figcaption>Scan to open</figcaption>
        </figure>
      </div>
      <p class="page-note">Expires within 48 hours · <a href="<?php echo ROOT ?>/">Clip another link</a></p>
      <script data-cfasync="false" nonce="<?php echo escapeHtml(cspNonce()) ?>">
        const code = <?php echo json_encode($usr, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const clipLabel = <?php echo json_encode(describeClipUrl($url)['label'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
      </script>
      <script data-cfasync="false" src="<?php echo ROOT ?>/out/new.js?v=<?php echo filemtime(ROOT_DIR . '/out/new.js'); ?>"></script>
    <?php else : ?>
      <div class="page-intro">
        <h1>Couldn't create a clip</h1>
        <?php if ($url === null) : ?>
          <p>No link was supplied.</p>
        <?php else : ?>
          <p><?php echo escapeHtml(ucfirst(rtrim($err, '.'))) ?>.</p>
          <p class="created-url"><?php echo escapeHtml($url) ?></p>
        <?php endif; ?>
      </div>
      <a class="button button--primary button--large" href="<?php echo ROOT ?>/">Try again</a>
    <?php endif; ?>
  </main>
</body>

</html>
