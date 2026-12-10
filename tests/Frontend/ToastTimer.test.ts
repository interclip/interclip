import { afterEach, expect, test, vi } from "vitest";
import { createToastTimer } from "../../js/lib/toast-timer";

afterEach(() => vi.useRealTimers());

test("dismisses after three seconds", () => {
  vi.useFakeTimers();
  const dismiss = vi.fn();
  createToastTimer(dismiss);
  vi.advanceTimersByTime(2999);
  expect(dismiss).not.toHaveBeenCalled();
  vi.advanceTimersByTime(1);
  expect(dismiss).toHaveBeenCalledOnce();
});

test("hover and focus independently pause dismissal and reset reading time", () => {
  vi.useFakeTimers();
  const dismiss = vi.fn();
  const timer = createToastTimer(dismiss);
  vi.advanceTimersByTime(2000);
  timer.pause("hover");
  timer.pause("focus");
  vi.advanceTimersByTime(10000);
  timer.resume("hover");
  vi.advanceTimersByTime(10000);
  expect(dismiss).not.toHaveBeenCalled();
  timer.resume("focus");
  vi.advanceTimersByTime(2999);
  expect(dismiss).not.toHaveBeenCalled();
  vi.advanceTimersByTime(1);
  expect(dismiss).toHaveBeenCalledOnce();
});

test("disposed timers cannot restart", () => {
  vi.useFakeTimers();
  const dismiss = vi.fn();
  const timer = createToastTimer(dismiss);
  timer.pause("focus");
  timer.dispose();
  timer.resume("focus");
  vi.advanceTimersByTime(10000);
  expect(dismiss).not.toHaveBeenCalled();
});
