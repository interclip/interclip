<?php

/**
 * A retrieved text clip. Expects $textClip from readTextPreview() and the
 * clip's $url for downloading the whole file. The text is in a read-only
 * textarea so select all stays inside the clip. The browser drops the newline
 * right after <textarea>, which keeps a blank first line of the text.
 */
?>
<div class="card retrieved-card retrieved-card--text">
    <label class="visually-hidden" for="clipText">Clip text</label>
    <textarea class="retrieved-textarea" id="clipText" rows="6" readonly>
<?php echo escapeHtml($textClip['text']) ?></textarea>
    <?php if ($textClip['truncated']) : ?>
        <p class="retrieved-note">Showing the first 64 KB. Download the file for the full text.</p>
    <?php endif; ?>
    <div class="retrieved-actions retrieved-actions--text">
        <?php if (!$textClip['truncated']) : ?>
            <button type="button" class="button button--primary button--large js-only" data-copy="<?php echo escapeHtml($textClip['text']) ?>">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 9h10v11H9z M5 15V4h10"/></svg>
                Copy text
            </button>
        <?php endif; ?>
        <a class="button button--large<?php echo $textClip['truncated'] ? ' button--primary' : '' ?>" href="<?php echo escapeHtml($url) ?>" download>Download</a>
    </div>
</div>
