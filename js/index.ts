import "./file";
import { formatTimeLeft, getRecentlyMadeClipEntries } from "./lib/recentClips";

const section = document.getElementById("recentClips") as HTMLElement;
const list = document.getElementById("recentClipsList") as HTMLUListElement;
const template = document.getElementById(
  "recentClipTemplate",
) as HTMLTemplateElement;

for (const clip of getRecentlyMadeClipEntries()) {
  const item = template.content.cloneNode(true) as DocumentFragment;
  item.querySelector("a")!.href = `${root}/${encodeURIComponent(clip.code)}`;
  item.querySelector(".recent-clip-code")!.textContent = clip.code;
  item.querySelector(".recent-clip-label")!.textContent = clip.label ?? "";
  item.querySelector(".recent-clip-time")!.textContent = formatTimeLeft(
    clip.expiresAt,
  );
  list.append(item);
}

section.hidden = list.childElementCount === 0;
