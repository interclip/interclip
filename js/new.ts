import { bindCopyButtons } from "./lib/copy";
import { rememberClip } from "./lib/recentClips";

bindCopyButtons();

declare global {
  const code: string;
  const clipLabel: string;
  const clipExpiresAt: number | null;
  const justCreated: boolean;
}

// Reloading or bookmarking the page must not add the clip again.
if (justCreated) rememberClip(code, clipLabel, clipExpiresAt ?? undefined);
