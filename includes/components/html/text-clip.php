<?php

/**
 * A text clip's preview, hidden until js/get.ts has read the start of the file
 * from $url and filled it in. The text is in a read-only textarea so select
 * all stays inside the clip.
 */
?>
<div class="card retrieved-card retrieved-card--text" id="textClip" data-text-src="<?php echo escapeHtml($url) ?>" data-text-limit="<?php echo TEXT_CLIP_PREVIEW_BYTES ?>" hidden>
    <label class="visually-hidden" for="clipText">Clip text</label>
    <textarea class="retrieved-textarea" id="clipText" rows="6" readonly></textarea>
    <p class="retrieved-note" data-text-truncated hidden>Showing the first 64 KB. Download the file for the full text.</p>
    <div class="retrieved-actions retrieved-actions--text">
        <button type="button" class="button button--primary button--large" data-copy="" data-text-copy>
            <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9h10v11H9z M5 15V4h10"/></svg>
            Copy text
        </button>
        <a class="button button--large" href="<?php echo escapeHtml($url) ?>" download data-text-download>Download</a>
    </div>
</div>
