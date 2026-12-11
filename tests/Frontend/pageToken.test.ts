import { expect, test } from "vitest";
import { createCodeHref, pageTokenExpired } from "../../js/lib/pageToken";

const LOADED = 1_800_000_000_000;

test("knows when the page's form token has run out", () => {
  // The server said the token has 60 seconds left when the page loaded.
  expect(pageTokenExpired(60, LOADED, LOADED)).toBe(false);
  expect(pageTokenExpired(60, LOADED, LOADED + 49_000)).toBe(false);
  // Leave time for the request itself to reach the server.
  expect(pageTokenExpired(60, LOADED, LOADED + 50_000)).toBe(true);
  expect(pageTokenExpired(0, LOADED, LOADED)).toBe(true);
});

test("links to the home page with the file link in the box", () => {
  expect(
    createCodeHref("", "https://files.interclip.app/fn0a/holiday photos.zip"),
  ).toBe(
    "/?link=https%3A%2F%2Ffiles.interclip.app%2Ffn0a%2Fholiday%20photos.zip",
  );
  expect(createCodeHref("/app", "https://x.example")).toBe(
    "/app/?link=https%3A%2F%2Fx.example",
  );
});
