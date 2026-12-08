<header>

  <?php

  include_once "lib/functions.php";
  include_once "anti-csrf.php";

  include_once __DIR__ . '/lib/upload.php';
  $menuCsrfToken = store();

  $index = 0;

  $pages = array(
    'clip' => ['', 'Clip a link'],
    'file' => ['file', 'Upload a file'],
    'receive' => ['receive', 'Receive a clip'],
    'privacy' => ['privacy', 'Privacy policy'],
  );

  if ($isStaff && $_ENV['ENVIRONMENT'] !== 'staging') {
    $pages += ['admin' => ['admin', 'Admin']];
  }

  $pages += ['about' => ['about', 'About']];

  include_once "components/html/adminbar.php";

  ?>

  <nav role="navigation" aria-label="Menu">
    <ul id="menu">

      <?php

      foreach ($pages as $page) {

        $index++;

        if ($page[0] !== "") {
          $page[0] = "$page[0]/";
        }

        if (strpos($page[1], '<span class="beta">') === false) {
          if ($page[0] == "about/") {
            echo '<li><a href="' . ROOT . '/about/">About</a></li><li class="triggerItem" id="triggerModal" aria-label="Open settings" role="button" tabindex="0"><svg class="settingsIcon" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M11.49 3.17c-.38-1.56-2.6-1.56-2.98 0a1.532 1.532 0 01-2.286.948c-1.372-.836-2.942.734-2.106 2.106.54.886.061 2.042-.947 2.287-1.561.379-1.561 2.6 0 2.978a1.532 1.532 0 01.947 2.287c-.836 1.372.734 2.942 2.106 2.106a1.532 1.532 0 012.287.947c.379 1.561 2.6 1.561 2.978 0a1.533 1.533 0 012.287-.947c1.372.836 2.942-.734 2.106-2.106a1.533 1.533 0 01.947-2.287c1.561-.379 1.561-2.6 0-2.978a1.532 1.532 0 01-.947-2.287c.836-1.372-.734-2.942-2.106-2.106a1.532 1.532 0 01-2.287-.947zM10 13a3 3 0 100-6 3 3 0 000 6z" clip-rule="evenodd"></path></svg></li>';
          } else {
            echo '<li><a href="' . ROOT . "/" . $page[0] . '">' . $page[1] . '</a></li> ';
          }
        } else {
          echo '<li style="display: none"><a href="' . ROOT . "/" . $page[0] . '">' . $page[1] . '</a></li> ';
        }
      }

      if (is_array($user) && !$isStaff && ($_ENV['AUTH_TYPE'] ?? 'account') === 'account') {
        echo '<li><button type="submit" form="logout-form" class="no-styles">Log out</button></li>';
      }

      ?>
    </ul>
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

<script data-cfasync="false" nonce="<?php echo htmlspecialchars(cspNonce(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
  const fileUploadLimit = <?php echo json_encode(uploadSizeLimit($user !== false)) ?>;
  const loggedIn = <?php echo json_encode($user !== false) ?>;
  const isAdmin = <?php echo json_encode($isStaff) ?>;
  const version = <?php echo json_encode($releaseName ?? '') ?>;
  const root = <?php echo json_encode(ROOT) ?>;
  const appUrl = <?php echo json_encode(rtrim((string) ($_ENV['APP_URL'] ?? ''), '/')) ?>;
  const fileUploadHost = <?php echo json_encode(strtolower((string) ($_ENV['FILES_UPLOAD_HOST'] ?? ''))) ?>;
  const csrfToken = <?php echo json_encode($menuCsrfToken) ?>;
</script>

<script data-cfasync="false" src="<?php echo ROOT ?>/out/menu.js"></script>
