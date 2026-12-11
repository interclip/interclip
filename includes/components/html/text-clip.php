<?php

/**
 * A retrieved text clip. Expects $textClip from readTextPreview() and the
 * clip's $url for downloading the whole file.
 */
?>
<div class="card retrieved-card retrieved-card--text">
    <pre class="retrieved-pre"><?php echo escapeHtml($textClip['text']) ?></pre>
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
