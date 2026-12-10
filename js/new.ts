import { a11yClick, alertUser } from "./ui-helpers";
import { rememberClip } from "./lib/recentClips";

const copyButton = document.getElementById("copyCode") as HTMLButtonElement;

const copyCode = async () => {
  await navigator.clipboard.writeText(code);
  await alertUser({
    toast: true,
    icon: "success",
    title: "Copied to clipboard",
  });
};

copyButton.onkeydown = (e) => {
  if (a11yClick(e)) {
    e.preventDefault();
    copyCode();
  }
};

copyButton.onclick = async () => {
  copyCode();
};

declare global {
  const code: string;
}

rememberClip(code);
