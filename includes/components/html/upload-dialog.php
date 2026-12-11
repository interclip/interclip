<?php // The upload progress dialog shared by the home and upload pages. ?>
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
