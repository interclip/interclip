import { afterEach, beforeEach, expect, test, vi } from "vitest";
import {
  clipCodeFromInput,
  foreignLink,
  pastedCode,
} from "../../js/lib/clipCode";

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

// A paste sets the field's value directly, past its maxlength, so it is cut
// to fit here; otherwise the extra characters scroll the boxes out of line.
test.each([
  ["abcdefgh", "abcde"],
  ["https://interclip.app/x7Kq2abc", "x7Kq2"],
  [" x7 Kq2 ", "x7Kq2"],
  ["abc", "abc"],
])("fits pasted %j into the field as %j", (input, expected) => {
  expect(pastedCode(input, 5)).toBe(expected);
});
