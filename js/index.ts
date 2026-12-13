import "./file";
import { formatTimeLeft, getRecentlyMadeClipEntries } from "./lib/recentClips";
import { linkFromFragment } from "./lib/pageToken";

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

// The upload dialog's "Create code" hands a link over in the fragment. Put it
// in the box, then drop it from the address so a reload or share leaves it out.
const handedOver = linkFromFragment(location.hash);
const clipInput = document.getElementById("search-input");
if (handedOver !== null && clipInput instanceof HTMLInputElement) {
  clipInput.value = handedOver;
  history.replaceState(null, "", location.pathname + location.search);
}
