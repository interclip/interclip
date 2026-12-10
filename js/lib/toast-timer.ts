type ToastPauseReason = "hover" | "focus";

// Give readers a full interval after hover/focus.
export function createToastTimer(dismiss: () => void, duration = 3000) {
  const paused = new Set<ToastPauseReason>();
  let disposed = false;
  let timer = setTimeout(dismiss, duration);

  return {
    pause(reason: ToastPauseReason) {
      paused.add(reason);
      clearTimeout(timer);
    },
    resume(reason: ToastPauseReason) {
      if (!paused.delete(reason) || paused.size || disposed) return;
      clearTimeout(timer);
      timer = setTimeout(dismiss, duration);
    },
    dispose() {
      disposed = true;
      clearTimeout(timer);
    },
  };
}
