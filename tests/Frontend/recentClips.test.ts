import { expect, test, vi } from "vitest";
import {
  formatTimeLeft,
  getRecentlyMadeClipEntries,
  rememberClip,
  removeDataPrompt,
} from "../../js/lib/recentClips";

const HOUR = 60 * 60 * 1000;
const now = 1_700_000_000_000;

test("rounds whole hours down so a fresh clip expires in 47 hours", () => {
  expect(formatTimeLeft(now + 48 * HOUR - 1000, now)).toBe("Expires in 47 hr.");
  expect(formatTimeLeft(now + 31.5 * HOUR, now)).toBe("Expires in 31 hr.");
  expect(formatTimeLeft(now + HOUR, now)).toBe("Expires in 1 hr.");
});

test("switches to minutes in the last hour", () => {
  expect(formatTimeLeft(now + 59 * 60 * 1000, now)).toBe("Expires in 59 min.");
  expect(formatTimeLeft(now + 30 * 1000, now)).toBe("Expires in 1 min.");
});

test("never shows a negative time", () => {
  expect(formatTimeLeft(now - HOUR, now)).toBe("Expires in 1 min.");
});

function stubSessionStorage() {
  const items = new Map<string, string>();
  vi.stubGlobal("sessionStorage", {
    getItem: (key: string) => items.get(key) ?? null,
    setItem: (key: string, value: string) => items.set(key, value),
    removeItem: (key: string) => items.delete(key),
  });
  vi.stubGlobal("localStorage", { removeItem: () => {} });
  return items;
}

test("remembers the link shown next to each recent clip", () => {
  stubSessionStorage();
  rememberClip("x7Kq2", "github.com/interclip/interclip");
  expect(getRecentlyMadeClipEntries()).toMatchObject([
    { code: "x7Kq2", label: "github.com/interclip/interclip" },
  ]);
  vi.unstubAllGlobals();
});

test("keeps clips saved before labels existed", () => {
  const items = stubSessionStorage();
  items.set(
    "recentClips",
    JSON.stringify([{ code: "Bd93m", expiresAt: Date.now() + HOUR }]),
  );
  expect(getRecentlyMadeClipEntries()).toMatchObject([{ code: "Bd93m" }]);
  vi.unstubAllGlobals();
});

test("asks before removing local data, counting recent clips", () => {
  expect(removeDataPrompt(0)).toBe("Remove your settings?");
  expect(removeDataPrompt(1)).toBe("Remove 1 recent clip and your settings?");
  expect(removeDataPrompt(2)).toBe("Remove 2 recent clips and your settings?");
});

test("keeps the expiry the server gives instead of starting a new 48 hours", () => {
  stubSessionStorage();
  const expiresAt = Date.now() + 5 * HOUR;
  rememberClip("x7Kq2", "example.com", expiresAt);
  expect(getRecentlyMadeClipEntries()).toMatchObject([
    { code: "x7Kq2", expiresAt },
  ]);
  vi.unstubAllGlobals();
});
