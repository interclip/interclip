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
                    <input type="text" inputmode="url" autocomplete="off" name="input" placeholder="https://youtu.be/dQw4w9WgXcQ" id="search-input" maxlength="2048" required autofocus />
                    <span class="input-wrapper">
                        <button type="button" id="recentClipsButton" class="history-button hidden" aria-label="Recent clips" aria-expanded="false" aria-controls="recentClips">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true">
                                <path d="M11.998 2.5A9.503 9.503 0 003.378 8H5.75a.75.75 0 010 1.5H2a1 1 0 01-1-1V4.75a.75.75 0 011.5 0v1.697A10.997 10.997 0 0111.998 1C18.074 1 23 5.925 23 12s-4.926 11-11.002 11C6.014 23 1.146 18.223 1 12.275a.75.75 0 011.5-.037 9.5 9.5 0 009.498 9.262c5.248 0 9.502-4.253 9.502-9.5s-4.254-9.5-9.502-9.5z"></path>
                                <path d="M12.5 7.25a.75.75 0 00-1.5 0v5.5c0 .27.144.518.378.651l3.5 2a.75.75 0 00.744-1.302L12.5 12.315V7.25z"></path>
                            </svg>
                        </button>
                        <select id="recentClips" class="hidden history-select" aria-label="Choose a recent clip">
                            <option value="" selected disabled>Choose a clip</option>
                        </select>
                    </span>
                </div>
                <button type="submit" class="button button--primary">Create clip</button>
            </form>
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
