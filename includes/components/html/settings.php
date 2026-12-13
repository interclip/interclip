<?php

/**
 * The settings dialog, opened by the gear in the menu (js-only). js/menu.ts
 * wires the theme radios and fills the removal question.
 */

?>
<dialog id="settingsModal" class="card settings-dialog" aria-labelledby="settingsTitle" closedby="any">
    <div class="settings-head">
        <h2 id="settingsTitle">Settings</h2>
        <form method="dialog">
            <button type="submit" class="settings-close" aria-label="Close settings">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6L6 18"></path></svg>
            </button>
        </form>
    </div>
    <div class="settings-group">
        <span class="settings-label" id="themeLabel">Color scheme</span>
        <div class="seg" role="radiogroup" aria-labelledby="themeLabel">
            <input type="radio" name="theme" id="theme-system" value="system" checked>
            <label for="theme-system">System</label>
            <input type="radio" name="theme" id="theme-light" value="light">
            <label for="theme-light">Light</label>
            <input type="radio" name="theme" id="theme-dark" value="dark">
            <label for="theme-dark">Dark</label>
        </div>
    </div>
    <div class="settings-group settings-danger">
        <span class="settings-label">Danger zone</span>
        <p>Clears settings and recent clips stored in this browser. Clips on the server are not deleted.</p>
        <details class="confirm" id="removeConfirm">
            <summary class="button button--danger">
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16 M9 7V4h6v3 M6 7l1 13h10l1-13 M10 11v5 M14 11v5"></path></svg>
                Remove all data
            </summary>
            <form method="dialog" class="confirm-body" id="removeData" aria-labelledby="removePrompt">
                <span id="removePrompt">Remove your recent clips and settings?</span>
                <button type="submit" class="button confirm-yes">Yes, remove</button>
            </form>
        </details>
    </div>
</dialog>
