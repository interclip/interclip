import { afterEach, expect, test, vi } from "vitest";
import { createThemeController } from "../../js/lib/theme";

afterEach(() => vi.unstubAllGlobals());

function setup(saved: string | null = null, blocked = false) {
  const storage = {
    getItem: vi.fn(() => {
      if (blocked) throw new Error("Storage blocked");
      return saved;
    }),
    setItem: vi.fn(() => {
      if (blocked) throw new Error("Storage blocked");
    }),
    removeItem: vi.fn(),
  };
  vi.stubGlobal("localStorage", storage);
  const select = Object.assign(new EventTarget(), { value: "system" });
  const stylesheet = { media: "(prefers-color-scheme: dark)" };
  const controller = createThemeController(
    select as HTMLSelectElement,
    stylesheet as HTMLLinkElement,
  );
  function choose(value: string) {
    select.value = value;
    select.dispatchEvent(new Event("change"));
  }
  return { select, stylesheet, storage, controller, choose };
}

test.each(["dark", "light"])("restores existing %s preferences", (theme) => {
  const { select, stylesheet, storage } = setup(theme);
  expect(storage.getItem).toHaveBeenCalledWith("dark-mode-toggle");
  expect(select.value).toBe(theme);
  expect(stylesheet.media).toBe(theme === "dark" ? "all" : "not all");
});

test("switches and persists explicit themes, then returns to native system tracking", () => {
  const { choose, stylesheet, storage } = setup();
  choose("dark");
  expect(stylesheet.media).toBe("all");
  expect(storage.setItem).toHaveBeenLastCalledWith("dark-mode-toggle", "dark");
  choose("light");
  expect(stylesheet.media).toBe("not all");
  expect(storage.setItem).toHaveBeenLastCalledWith("dark-mode-toggle", "light");
  choose("system");
  expect(stylesheet.media).toBe("(prefers-color-scheme: dark)");
  expect(storage.removeItem).toHaveBeenCalledWith("dark-mode-toggle");
});

test("invalid preferences fall back to system", () => {
  const { select, stylesheet } = setup("invalid");
  expect(select.value).toBe("system");
  expect(stylesheet.media).toBe("(prefers-color-scheme: dark)");
});

test("storage restrictions do not prevent switching themes", () => {
  const { choose, stylesheet } = setup(null, true);
  expect(() => choose("dark")).not.toThrow();
  expect(stylesheet.media).toBe("all");
});

test("clearing local data resets both the dropdown and stylesheet", () => {
  const { select, stylesheet, controller } = setup("dark");
  controller.reset();
  expect(select.value).toBe("system");
  expect(stylesheet.media).toBe("(prefers-color-scheme: dark)");
});
