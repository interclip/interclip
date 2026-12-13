<?php

/**
 * The receive form. Set $receiveCode and $receiveError (HTML, already
 * escaped) before including it to show a failed lookup.
 */
$receiveCode ??= '';
$receiveError ??= '';
?>
<div class="card receive-card">
    <form id="inputform" name="form" action="<?php echo ROOT ?>/get" method="POST">
        <input type="hidden" name="token" value="<?= htmlspecialchars(store(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" />
        <label for="code">Clip code</label>
        <div class="code-input<?php echo $receiveError !== '' ? ' is-error' : '' ?>">
            <input
                type="text"
                name="clip_code"
                id="code"
                value="<?php echo escapeHtml($receiveCode) ?>"
                maxlength="5"
                pattern="[A-Za-z0-9]{5}"
                autocomplete="off"
                autocapitalize="off"
                spellcheck="false"
                <?php if ($receiveError !== '') : ?>aria-invalid="true" aria-describedby="codeError"<?php endif; ?>
                required
                autofocus>
        </div>
        <div class="form-live" aria-live="polite">
            <p class="form-note" id="foreignLink" hidden>
                That links to another site, not to a clip.
                <a href="<?php echo ROOT ?>/">Create a clip of it</a>
            </p>
        </div>
        <?php if ($receiveError !== '') : ?>
            <div class="form-error" id="codeError" role="alert">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 8v5 M12 16.5v.5 M10.3 4.2L2.8 17.5a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.2a2 2 0 0 0-3.4 0z"/></svg>
                <span><?php echo $receiveError ?></span>
            </div>
        <?php endif; ?>
        <button type="submit" class="button button--primary button--large">Retrieve</button>
    </form>
</div>
