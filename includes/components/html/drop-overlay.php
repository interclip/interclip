<?php

/**
 * Shown by js/file.ts while a file or link is dragged over the page. The file
 * message is left out when uploads are off, so files are not taken then.
 */
$dropFiles = filter_var($_ENV['FILE_UPLOAD_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN);

?>
<div class="drop-overlay" id="dropOverlay" aria-hidden="true" hidden>
    <div class="drop-frame">
        <?php if ($dropFiles) : ?>
            <div class="drop-message" data-for="file">
                <svg aria-hidden="true" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15V4 M7.5 8.5L12 4l4.5 4.5 M4 15v4.5h16V15"/></svg>
                <strong>Drop to upload</strong>
                <span>You can check it before it is sent. Up to <?php echo formatBytes(uploadSizeLimit($user !== false)) ?>.</span>
            </div>
        <?php endif; ?>
        <div class="drop-message" data-for="link">
            <svg aria-hidden="true" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1 M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg>
            <strong>Drop to clip this link</strong>
            <span>It goes into the box, ready to create.</span>
        </div>
    </div>
</div>
