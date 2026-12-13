<!DOCTYPE html>
<html lang="en">

<head>
    <?php
    include_once "includes/header.php";
    ?>
    <title>Upload a file | Interclip</title>

    <link rel="stylesheet" type="text/css" href="<?php echo ROOT ?>/css/file.css?v=<?php echo filemtime(ROOT_DIR . '/css/file.css'); ?>">
</head>

<body>
    <a class="skip-link" href="#maincontent">Skip to main</a>
    <?php
    require_once "includes/anti-csrf.php";
    store();
    include("includes/menu.php");
    ?>
    <?php
    $fileUpload = filter_var($_ENV['FILE_UPLOAD_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN);
    $uploadLimit = $user !== false ? '100 GB' : '1 GB';
    $startWithText = ($_GET['type'] ?? '') === 'text';
    ?>
    <main id="maincontent" class="page rise">
        <div class="page-intro">
            <h1>Upload a file</h1>
            <p>Any file type. Anyone with the code can download it, and files are deleted after <?php echo FILE_RETENTION_DAYS ?> days.</p>
        </div>
        <?php if ($fileUpload) : ?>
            <div class="card upload-card js-only">
                <div class="upload-tabs">
                    <div class="seg" role="radiogroup" aria-label="What to upload">
                        <input type="radio" name="what" id="what-file" value="file"<?php echo $startWithText ? '' : ' checked' ?>>
                        <label for="what-file">File</label>
                        <input type="radio" name="what" id="what-text" value="text"<?php echo $startWithText ? ' checked' : '' ?>>
                        <label for="what-text">Text</label>
                    </div>
                    <div class="upload-panel upload-panel--file">
                        <button type="button" class="dropzone" id="dropzone">
                            <svg aria-hidden="true" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4 M7 9l5-5 5 5 M4 16v4h16v-4"/></svg>
                            <span class="dropzone-title">Drop a file here, or <span class="dropzone-browse">browse</span></span>
                            <span class="dropzone-note">Up to <?php echo $uploadLimit ?>, one file at a time · Ctrl+V works too</span>
                        </button>
                    </div>
                    <form class="upload-panel upload-panel--text" id="gist">
                        <textarea class="mono" name="data" aria-label="Text snippet" placeholder="Eggs, chocolate, milk" required></textarea>
                        <button type="submit" class="button button--primary button--large">Create clip from text</button>
                    </form>
                </div>
            </div>
            <noscript>
                <p class="page-note">Uploading needs JavaScript. You can still <a href="<?php echo ROOT ?>/">clip a link</a>.</p>
            </noscript>
            <?php include "includes/components/html/upload-dialog.php"; ?>
            <script data-cfasync="false" src="<?php echo ROOT ?>/out/file.js?v=<?php echo filemtime(ROOT_DIR . '/out/file.js'); ?>" defer></script>
        <?php else : ?>
            <div class="card upload-card upload-card--off">
                <p>File uploads are paused while we work on a fix. See
                    <a href="https://github.com/interclip/interclip/issues/59" target="_blank" rel="noreferrer nofollow">issue #59</a>
                    for details.</p>
            </div>
        <?php endif; ?>
    </main>
    <?php include "includes/components/html/drop-overlay.php"; ?>
</body>

</html>
