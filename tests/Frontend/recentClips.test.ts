import { expect, test } from "vitest";
import { formatTimeLeft } from "../../js/lib/recentClips";

const HOUR = 60 * 60 * 1000;
const now = 1_700_000_000_000;

test("rounds whole hours down so a fresh clip reads 47 h left", () => {
  expect(formatTimeLeft(now + 48 * HOUR - 1000, now)).toBe("47 h left");
  expect(formatTimeLeft(now + 31.5 * HOUR, now)).toBe("31 h left");
  expect(formatTimeLeft(now + HOUR, now)).toBe("1 h left");
});

test("switches to minutes in the last hour", () => {
  expect(formatTimeLeft(now + 59 * 60 * 1000, now)).toBe("59 min left");
  expect(formatTimeLeft(now + 30 * 1000, now)).toBe("1 min left");
});

test("never shows a negative time", () => {
  expect(formatTimeLeft(now - HOUR, now)).toBe("1 min left");
});
