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
    ?>
    <main id="maincontent" class="page rise">
        <div class="page-intro">
            <h1><label for="search-input">Paste your link here!</label></h1>
            <p>Get a 5-character code that works on any device for 48 hours.</p>
        </div>
        <div class="card clip-card">
            <form name="urlform" id="content" class="clip-form" action="<?php echo ROOT ?>/set" method="POST">
                <input type="hidden" name="token" value="<?= htmlspecialchars(store(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
                <div class="field">
                    <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"></path></svg>
                    <input type="text" inputmode="url" autocomplete="off" name="input" placeholder="youtu.be/dQw4w9WgXcQ" autocapitalize="off" spellcheck="false" id="search-input" maxlength="2048" required autofocus />
                </div>
                <button type="submit" class="button button--primary">Create clip</button>
                <div class="clip-hint">
                    <span>https:// is added for you</span>
                    <a href="<?php echo ROOT ?>/file">Share text or a file instead</a>
                </div>
            </form>
            <section class="recent-clips" id="recentClips" aria-labelledby="recentClipsTitle" hidden>
                <h2 id="recentClipsTitle">Recent clips</h2>
                <ul id="recentClipsList"></ul>
                <template id="recentClipTemplate">
                    <li>
                        <a class="recent-clip">
                            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1L3.5 8.4 M3.5 3.8v4.6h4.6 M12 7.5V12l3 2"></path></svg>
                            <span class="recent-clip-code mono"></span>
                            <span class="recent-clip-label"></span>
                            <span class="recent-clip-time"></span>
                        </a>
                    </li>
                </template>
            </section>
        </div>
        <dialog id="modal">
            <progress id="progressBar" value="0" max="100"></progress>
            <span class="percentage-bar">
                0%
            </span>
            <span class="percentage-bar">
                0%
            </span>
            <br />
            <span id="file-progress">
                0 B / 0 B
            </span>
            <div>
                <span class="control-icon" title="Cancel upload" tabindex="0" id="cancel-upload">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
        </dialog>
    </main>
    <script data-cfasync="false" src="<?php echo ROOT ?>/out/index.js?v=<?php echo filemtime(ROOT_DIR . '/out/index.js'); ?>" defer> </script>
</body>

</html>
