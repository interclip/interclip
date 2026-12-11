import { expect, test } from "vitest";
import { clipCodeFromInput } from "../../js/lib/clipCode";

// Same cases as tests/Unit/ClipCodeInputTest.php: both sides must agree.
test.each([
  ["x7Kq2", "x7Kq2"],
  [" x7Kq2", "x7Kq2"],
  ["  x7Kq2\n", "x7Kq2"],
  ["https://interclip.app/x7Kq2", "x7Kq2"],
  ["interclip.app/x7Kq2", "x7Kq2"],
  ["https://interclip.app/x7Kq2/", "x7Kq2"],
  ["https://interclip.app/x7Kq2?ref=qr#top", "x7Kq2"],
  ["   ", ""],
])("reads %j as %j", (input, expected) => {
  expect(clipCodeFromInput(input)).toBe(expected);
});
