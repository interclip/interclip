<?php

include_once __DIR__ . '/lib/init.php';
include_once __DIR__ . '/lib/sentry.php';
include_once __DIR__ . '/lib/headers.php';
include_once __DIR__ . '/lib/auth.php';
include_once __DIR__ . '/anti-csrf.php';
startSecureSession();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include_once "header.php";
    include_once "lib/functions.php";

    $status = (int) ($statusCode ?? $_SERVER['REDIRECT_STATUS'] ?? 404);
    [$errorTitle, $message] = $errorCopy ?? errorPageCopy($status);
    $errorActions ??= 'home';
    ?>
    <title><?php echo escapeHtml($errorTitle); ?> | Interclip</title>
</head>

<body>
    <a class="skip-link" href="#maincontent">Skip to main</a>
    <?php include "menu.php"; ?>
    <main id="maincontent" class="page rise">
        <div class="page-intro">
            <h1><?php echo escapeHtml($errorTitle); ?></h1>
            <p><?php echo escapeHtml($message); ?></p>
        </div>
        <div class="page-actions">
            <?php if ($errorActions === 'logout') : ?>
                <form method="POST" action="<?php echo ROOT ?>/logout">
                    <input type="hidden" name="token" value="<?php echo escapeHtml(store()) ?>">
                    <button type="submit" class="button button--primary button--large">Log out</button>
                </form>
                <a class="button button--large" href="<?php echo ROOT ?>/">Cancel</a>
            <?php elseif ($errorActions === 'login') : ?>
                <a class="button button--primary button--large" href="<?php echo ROOT ?>/login">Try again</a>
                <a class="button button--large" href="<?php echo ROOT ?>/">Clip a link</a>
            <?php else : ?>
                <a class="button button--primary button--large" href="<?php echo ROOT ?>/">Clip a link</a>
                <a class="button button--large" href="<?php echo ROOT ?>/receive">Receive a clip</a>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>
