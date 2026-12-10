// Keep the existing key so saved preferences survive the replacement.
const storageKey = "dark-mode-toggle";
type Theme = "light" | "dark" | "system";

function parseTheme(value: string | null): Theme {
  return value === "light" || value === "dark" ? value : "system";
}

export function createThemeController(
  select: HTMLSelectElement,
  stylesheet: HTMLLinkElement,
) {
  function apply(theme: Theme) {
    select.value = theme;
    stylesheet.media =
      theme === "system"
        ? "(prefers-color-scheme: dark)"
        : theme === "dark"
          ? "all"
          : "not all";
  }

  let saved: string | null = null;
  try {
    saved = localStorage.getItem(storageKey);
  } catch {
    // Theme switching still works when browser storage is unavailable.
  }
  apply(parseTheme(saved));

  select.addEventListener("change", () => {
    const theme = parseTheme(select.value);
    apply(theme);
    try {
      if (theme === "system") localStorage.removeItem(storageKey);
      else localStorage.setItem(storageKey, theme);
    } catch {
      // The preference applies to this page even if it cannot be saved.
    }
  });

  return { reset: () => apply("system") };
}
