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
  const radios = ["dark", "light", "system"].map((value) =>
    Object.assign(new EventTarget(), { value, checked: false }),
  );
  const checked = () => radios.find((radio) => radio.checked)?.value;
  const stylesheet = { media: "(prefers-color-scheme: dark)" };
  const controller = createThemeController(
    radios as unknown as HTMLInputElement[],
    stylesheet as HTMLLinkElement,
  );
  function choose(value: string) {
    for (const radio of radios) radio.checked = radio.value === value;
    radios
      .find((radio) => radio.value === value)!
      .dispatchEvent(new Event("change"));
  }
  return { checked, stylesheet, storage, controller, choose };
}

test.each(["dark", "light"])("restores existing %s preferences", (theme) => {
  const { checked, stylesheet, storage } = setup(theme);
  expect(storage.getItem).toHaveBeenCalledWith("dark-mode-toggle");
  expect(checked()).toBe(theme);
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
  const { checked, stylesheet } = setup("invalid");
  expect(checked()).toBe("system");
  expect(stylesheet.media).toBe("(prefers-color-scheme: dark)");
});

test("storage restrictions do not prevent switching themes", () => {
  const { choose, stylesheet } = setup(null, true);
  expect(() => choose("dark")).not.toThrow();
  expect(stylesheet.media).toBe("all");
});

test("clearing local data resets both the choice and stylesheet", () => {
  const { checked, stylesheet, controller } = setup("dark");
  controller.reset();
  expect(checked()).toBe("system");
  expect(stylesheet.media).toBe("(prefers-color-scheme: dark)");
});
