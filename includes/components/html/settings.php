<dark-mode-toggle id="dark-mode-toggle-1"></dark-mode-toggle>

<dialog id="settingsModal" aria-labelledby="settingsTitle" closedby="any">

  <!-- Modal content -->
  <div class="modal-content">
    <form method="dialog">
      <button type="submit" class="closeBtn no-styles" aria-label="Close settings">&times;</button>
    </form>
    <h2 id="settingsTitle">Settings</h2>
    <p>Here you can change some of Interclip's settings.</p>
    <noscript>
      <p>Enable JavaScript to change settings or clear local data. But don’t fret: with JavaScript disabled, Interclip won’t save settings or recent clips in this browser. Your theme follows your browser or system preference.</p>
    </noscript>
    <fieldset id="settingsControls" disabled>
      <h3>Color scheme</h3>
      <div class="select">
        <select name="slct" id="slct" class="slct">
          <option value="dark">Dark 🌑</option>
          <option value="light">Light ☀️</option>
          <option id="systemOption" value="system" selected>System</option>
        </select>
      </div>
      <h3>Danger zone</h3>
      <p>Clear all local data, including settings and recently made clips. Note that this does not delete any actual clips on the server, just their local cache.</p>
      <button class="btn-remove" id="removeData">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
        </svg>
        <span>
          Remove all data
        </span>
      </button>
    </fieldset>
  </div>

</dialog>
