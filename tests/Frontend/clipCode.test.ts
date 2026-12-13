import { afterEach, beforeEach, expect, test, vi } from "vitest";
import { clipCodeFromInput, foreignLink } from "../../js/lib/clipCode";

beforeEach(() => vi.stubGlobal("location", { host: "interclip.app" }));
afterEach(() => vi.unstubAllGlobals());

// Same cases as tests/Unit/ClipCodeInputTest.php: both sides must agree.
test.each([
  ["x7Kq2", "x7Kq2"],
  [" x7Kq2", "x7Kq2"],
  ["  x7Kq2\n", "x7Kq2"],
  ["https://interclip.app/x7Kq2", "x7Kq2"],
  ["interclip.app/x7Kq2", "x7Kq2"],
  ["HTTPS://Interclip.App/x7Kq2", "x7Kq2"],
  ["https://interclip.app/x7Kq2/", "x7Kq2"],
  ["https://interclip.app/x7Kq2?ref=qr#top", "x7Kq2"],
  ["   ", ""],
])("reads %j as %j", (input, expected) => {
  expect(clipCodeFromInput(input)).toBe(expected);
});

test.each([
  "https://example.com/x7Kq2",
  "example.com/x7Kq2",
  "https://interclip.app.example.com/x7Kq2",
  "https://interclip.app:8443/x7Kq2",
])("takes no code from %j, which is not an Interclip link", (input) => {
  expect(clipCodeFromInput(input)).toBe(input);
});

test("offers links to other sites as links", () => {
  expect(foreignLink(" https://example.com/x7Kq2\n")).toBe(
    "https://example.com/x7Kq2",
  );
  expect(foreignLink("example.com/page")).toBe("example.com/page");
  for (const input of ["x7Kq2", "https://interclip.app/x7Kq2", "   "]) {
    expect(foreignLink(input)).toBeNull();
  }
});
