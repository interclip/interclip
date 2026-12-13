<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include_once "includes/header.php";
    ?>
    <title>Interclip - easy peasy clipboard sharing</title>

    <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/index.css?v=<?php echo filemtime(ROOT_DIR . '/css/index.css'); ?>">
    <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/file.css">
</head>

<body>

    <a class="skip-link" href="#maincontent">Skip to main</a>
    <?php

    require_once "includes/anti-csrf.php";
    store();
    include "includes/menu.php";

    // Set by /set when creating a clip failed; see public/core/set.php.
    $clipInput ??= '';
    $clipFailure ??= null;
    $clipRetryAfter ??= 0;
    ?>
    <main id="maincontent" class="page rise">
        <div class="page-intro">
            <h1><label for="search-input">Paste your link here!</label></h1>
            <p>Get a 5-character code that works on any device for 48 hours.</p>
        </div>
        <div class="card clip-card">
            <form name="urlform" id="content" class="clip-form" action="<?php echo ROOT ?>/set" method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars(store(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
                <div class="field<?php echo $clipFailure === 'not-link' ? ' is-error' : '' ?>">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"></path></svg>
                    <input type="text" inputmode="url" autocomplete="off" name="input" placeholder="https://youtu.be/dQw4w9WgXcQ" autocapitalize="off" spellcheck="false" id="search-input" maxlength="2048" value="<?php echo escapeHtml($clipInput) ?>"<?php if ($clipFailure !== null) : ?> aria-describedby="clipError"<?php endif; ?><?php if ($clipFailure === 'not-link') : ?> aria-invalid="true"<?php endif; ?> required autofocus />
                </div>
                <button type="submit" class="button button--primary">Create clip</button>
                <?php if ($clipFailure !== null) : ?>
                    <div class="form-error" id="clipError" role="alert">
                        <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5 M12 16.5v.5 M10.3 4.2L2.8 17.5a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0z"/></svg>
                        <span>
                            <?php echo clipFormError($clipFailure, $clipRetryAfter) ?>
                            <?php if ($clipFailure === 'not-link') : ?>
                                <a href="<?php echo ROOT ?>/file?type=text">Share it as text instead</a>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endif; ?>
                <?php if ($clipFailure !== 'not-link') : ?>
                    <div class="clip-hint">
                        <a href="<?php echo ROOT ?>/file">Share text or a file instead</a>
                    </div>
                <?php endif; ?>
            </form>
            <section class="recent-clips" id="recentClips" aria-labelledby="recentClipsTitle" hidden>
                <div class="recent-clips-head">
                    <h2 id="recentClipsTitle">Recent clips</h2>
                    <span aria-hidden="true">Expires</span>
                </div>
                <ul id="recentClipsList"></ul>
                <template id="recentClipTemplate">
                    <li>
                        <a class="recent-clip">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1L3.5 8.4 M3.5 3.8v4.6h4.6 M12 7.5V12l3 2"></path></svg>
                            <span class="recent-clip-code mono"></span>
                            <span class="recent-clip-label"></span>
                            <span class="visually-hidden">Expires</span>
                            <span class="recent-clip-time"></span>
                        </a>
                    </li>
                </template>
            </section>
        </div>
        <?php include "includes/components/html/upload-dialog.php"; ?>
    </main>
    <?php include "includes/components/html/drop-overlay.php"; ?>
    <script data-cfasync="false" src="<?php echo ROOT ?>/out/index.js?v=<?php echo filemtime(ROOT_DIR . '/out/index.js'); ?>" defer> </script>
</body>

</html>
