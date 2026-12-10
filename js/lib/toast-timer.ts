// Give readers a full interval after hover/focus or returning to the tab.
export function createToastTimer(dismiss: () => void, duration = 3000) {
  const paused = new Set<string>();
  let disposed = false;
  let timer = setTimeout(dismiss, duration);

  return {
    pause(reason: string) {
      paused.add(reason);
      clearTimeout(timer);
    },
    resume(reason: string) {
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
