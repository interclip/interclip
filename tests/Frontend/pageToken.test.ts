import { afterEach, expect, test, vi } from "vitest";
import {
  createCodeHref,
  linkFromFragment,
  pageTokenExpired,
} from "../../js/lib/pageToken";

afterEach(() => vi.unstubAllGlobals());

const LOADED = 1_800_000_000_000;

test("knows when the page's form token has run out", () => {
  // The server said the token has 60 seconds left when the page loaded.
  expect(pageTokenExpired(60, LOADED, LOADED)).toBe(false);
  expect(pageTokenExpired(60, LOADED, LOADED + 49_000)).toBe(false);
  // Leave time for the request itself to reach the server.
  expect(pageTokenExpired(60, LOADED, LOADED + 50_000)).toBe(true);
  expect(pageTokenExpired(0, LOADED, LOADED)).toBe(true);
});

// The link travels in the fragment, so the server never sees it.
test("links to the home page with the file link in the box", () => {
  vi.stubGlobal("location", { origin: "https://interclip.app" });
  expect(
    createCodeHref("", "https://files.interclip.app/fn0a/holiday photos.zip"),
  ).toBe(
    "https://interclip.app/#link=https%3A%2F%2Ffiles.interclip.app%2Ffn0a%2Fholiday+photos.zip",
  );
  expect(createCodeHref("/app", "https://x.example/?a=1&b=2")).toBe(
    "https://interclip.app/app/#link=https%3A%2F%2Fx.example%2F%3Fa%3D1%26b%3D2",
  );
});

test("reads the link back from the home page's fragment", () => {
  for (const url of [
    "https://files.interclip.app/fn0a/holiday photos.zip",
    "https://x.example/?a=1&b=2#top",
  ]) {
    vi.stubGlobal("location", { origin: "https://interclip.app" });
    expect(linkFromFragment(new URL(createCodeHref("", url)).hash)).toBe(url);
  }
  expect(linkFromFragment("")).toBeNull();
  expect(linkFromFragment("#maincontent")).toBeNull();
  expect(linkFromFragment("#link=")).toBeNull();
});
