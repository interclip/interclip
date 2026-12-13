<?php

/**
 * The upload dialog shared by the home and upload pages. js/file.ts sets
 * data-state and fills the data-upload-* fields; CSS shows one section.
 */
$errorIcon = '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5 M12 16.5v.5 M10.3 4.2L2.8 17.5a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0z"/></svg>';
?>
<dialog id="modal" class="card upload-dialog" data-state="confirm" aria-labelledby="upload-title-confirm">
    <section class="upload-state" data-for="confirm">
        <h2 id="upload-title-confirm">Upload this file?</h2>
        <div class="upload-file">
            <div class="upload-file-name" data-upload-name></div>
            <div class="upload-file-size" data-upload-size></div>
        </div>
        <p class="upload-note">
            Anyone with the code can download it. It is deleted after <?php echo FILE_RETENTION_DAYS ?> days.
            <span data-upload-skipped></span>
        </p>
        <div class="upload-actions">
            <button type="button" class="button button--primary" data-upload-start>Upload</button>
            <button type="button" class="button" data-upload-close>Cancel</button>
        </div>
    </section>

    <section class="upload-state" data-for="uploading">
        <h2 id="upload-title-uploading">Uploading</h2>
        <div class="upload-progress">
            <div class="upload-progress-row">
                <span class="upload-file-name" data-upload-name></span>
                <span class="upload-percent" data-upload-percent>0%</span>
            </div>
            <progress class="bar" id="progressBar" aria-label="Upload progress" value="0" max="100"></progress>
            <span class="upload-bytes" id="file-progress"></span>
        </div>
        <p class="upload-note">Keep this tab open until it finishes. <span data-upload-skipped></span></p>
        <button type="button" class="button" id="cancel-upload">Cancel upload</button>
    </section>

    <section class="upload-state" data-for="failed">
        <h2 id="upload-title-failed">Upload failed</h2>
        <div class="upload-file">
            <div class="upload-file-name" data-upload-name></div>
            <div class="upload-file-size" data-upload-size></div>
        </div>
        <div class="form-error" role="alert"><?php echo $errorIcon ?><span data-upload-error></span></div>
        <div class="upload-actions">
            <button type="button" class="button button--primary" data-upload-start>Try again</button>
            <button type="button" class="button" data-upload-choose>Choose another</button>
        </div>
    </section>

    <section class="upload-state" data-for="nocode">
        <h2 id="upload-title-nocode">File uploaded, no code yet</h2>
        <div class="upload-file">
            <div class="upload-file-name" data-upload-name></div>
            <div class="upload-file-size"><span data-upload-size></span> · uploaded</div>
        </div>
        <div class="form-error" role="alert"><?php echo $errorIcon ?><span>The page was open for too long to save the clip. Your file is safe, there is no need to upload it again.</span></div>
        <div class="upload-actions">
            <a class="button button--primary" data-upload-create>Create code</a>
            <button type="button" class="button" data-copy="">Copy file link</button>
        </div>
    </section>
</dialog>
