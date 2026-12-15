import { enum as zodEnum } from "zod/mini";
import type { infer as Infer } from "zod/mini";

// Keep the existing key so saved preferences survive the replacement.
const storageKey = "dark-mode-toggle";
const themeSchema = zodEnum(["light", "dark", "system"]);
type Theme = Infer<typeof themeSchema>;

function parseTheme(value: string | null): Theme {
  const result = themeSchema.safeParse(value);
  return result.success ? result.data : "system";
}

/** Drives the Dark / Light / System radio buttons in the settings dialog. */
export function createThemeController(
  radios: ArrayLike<HTMLInputElement>,
  stylesheet: HTMLLinkElement,
) {
  function apply(theme: Theme) {
    for (const radio of Array.from(radios)) {
      radio.checked = radio.value === theme;
    }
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

  for (const radio of Array.from(radios)) {
    radio.addEventListener("change", () => {
      const theme = parseTheme(radio.value);
      apply(theme);
      try {
        if (theme === "system") localStorage.removeItem(storageKey);
        else localStorage.setItem(storageKey, theme);
      } catch {
        // The preference applies to this page even if it cannot be saved.
      }
    });
  }

  return { reset: () => apply("system") };
}
