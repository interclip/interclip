<header class="site-header">

  <?php

  include_once "lib/functions.php";
  include_once "anti-csrf.php";

  include_once __DIR__ . '/lib/upload.php';
  $menuCsrfToken = store();

  $settingsIcon = <<<'SVG'
  <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15.2a3.2 3.2 0 1 0 0-6.4 3.2 3.2 0 0 0 0 6.4z M19.4 13.5l1.6 1.2-2 3.5-1.9-.8a7.6 7.6 0 0 1-2.6 1.5L14.2 21h-4.4l-.3-2.1a7.6 7.6 0 0 1-2.6-1.5l-1.9.8-2-3.5 1.6-1.2a7.8 7.8 0 0 1 0-3L3 9.3l2-3.5 1.9.8a7.6 7.6 0 0 1 2.6-1.5L9.8 3h4.4l.3 2.1a7.6 7.6 0 0 1 2.6 1.5l1.9-.8 2 3.5-1.6 1.2a7.8 7.8 0 0 1 0 3z"></path></svg>
  SVG;

  $pages = array(
    // page => [path, title, short title]
    'clip' => ['', 'Clip a link', 'Clip'],
    'file' => ['file/', 'Upload a file', 'Upload'],
    'receive' => ['receive/', 'Receive a clip', 'Receive'],
  );

  if ($isStaff && $_ENV['ENVIRONMENT'] !== 'staging') {
    $pages += ['admin' => ['admin/', 'Admin', 'Admin']];
  }

  $pages += ['about' => ['about/', 'About', 'About']];

  $currentPage = currentMenuPage((string) ($_SERVER['REQUEST_URI'] ?? '/'), ROOT);

  include_once "components/html/adminbar.php";

  ?>

  <nav class="site-nav" aria-label="Menu">
    <a class="nav-link nav-home" href="<?php echo ROOT ?>/" aria-label="Interclip home">
      <img src="<?php echo ROOT ?>/img/logo.svg" alt="" width="28" height="28">
    </a>
    <?php foreach ($pages as $key => [$path, $title, $shortTitle]) : ?>
      <a class="nav-link" href="<?php echo ROOT . '/' . $path ?>"<?php echo $key === $currentPage ? ' aria-current="page"' : '' ?>>
        <span class="menu-title-full"><?php echo escapeHtml($title) ?></span>
        <span class="menu-title-short"><?php echo escapeHtml($shortTitle) ?></span>
      </a>
    <?php endforeach; ?>
    <button type="button" class="nav-link nav-settings js-only" id="triggerModal" aria-label="Open settings" commandfor="settingsModal" command="show-modal"><?php echo $settingsIcon ?></button>
  </nav>
  <?php if (is_array($user) && ($_ENV['AUTH_TYPE'] ?? 'account') === 'account') : ?>
    <form method="POST" action="<?php echo ROOT ?>/logout/" id="logout-form" hidden>
      <input type="hidden" name="token" value="<?php echo escapeHtml(store()) ?>">
    </form>
  <?php endif; ?>
  <?php
  include_once "components/html/settings.php";
  ?>

</header>

<div id="alert-status" class="alert-status" role="status" aria-atomic="true"></div>

<script data-cfasync="false" nonce="<?php echo htmlspecialchars(cspNonce(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  const fileUploadLimit = <?php echo json_encode(uploadSizeLimit($user !== false)) ?>;
  const loggedIn = <?php echo json_encode($user !== false) ?>;
  const isAdmin = <?php echo json_encode($isStaff) ?>;
  const version = <?php echo json_encode($releaseName ?? '') ?>;
  const root = <?php echo json_encode(ROOT) ?>;
  const appUrl = <?php echo json_encode(rtrim((string) ($_ENV['APP_URL'] ?? ''), '/')) ?>;
  const publicFilesBase = <?php echo json_encode(publicFilesBase($_ENV)) ?>;
  const fileUploadOrigin = <?php echo json_encode(uploadOrigin($_ENV)) ?>;
  const csrfToken = <?php echo json_encode($menuCsrfToken) ?>;
  const csrfTokenExpiresIn = <?php echo max(0, (int) ($_SESSION['token-expire'] ?? 0) - time()) ?>;
</script>

<script data-cfasync="false" src="<?php echo ROOT ?>/out/menu.js?v=<?php echo filemtime(ROOT_DIR . '/out/menu.js'); ?>"></script>
