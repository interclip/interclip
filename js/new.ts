import { bindCopyButtons } from "./lib/copy";
import { rememberClip } from "./lib/recentClips";

bindCopyButtons();

declare global {
  const code: string;
}

rememberClip(code);
