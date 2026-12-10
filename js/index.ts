import "./file";
import { getRecentlyMadeClipEntries, isClipCode } from "./lib/recentClips";
const historyBtn = document.getElementById(
  "recentClipsButton",
) as HTMLButtonElement;
const selectDropdown = document.getElementById(
  "recentClips",
) as HTMLSelectElement;

function setHistoryOpen(open: boolean) {
  selectDropdown.classList.toggle("hidden", !open);
  historyBtn.setAttribute("aria-expanded", String(open));
}

window.addEventListener("click", (event) => {
  const target = event.target as Node;
  if (!selectDropdown.contains(target) && !historyBtn.contains(target)) {
    setHistoryOpen(false);
  }
});

historyBtn.addEventListener("click", () => {
  const open = selectDropdown.classList.contains("hidden");
  setHistoryOpen(open);
  if (open) selectDropdown.focus();
});

selectDropdown.addEventListener("keydown", (event) => {
  if (event.key === "Escape") {
    setHistoryOpen(false);
    historyBtn.focus();
  }
});

selectDropdown.addEventListener("blur", (event) => {
  if (event.relatedTarget !== historyBtn) setHistoryOpen(false);
});

selectDropdown.onchange = () => {
  const selectedCode = selectDropdown.value;
  if (isClipCode(selectedCode)) {
    location.assign(`${root}/${encodeURIComponent(selectedCode)}`);
  }
};

const recentlyMade = getRecentlyMadeClipEntries();

if (recentlyMade.length > 0) {
  historyBtn.classList.remove("hidden");
  for (const clip of recentlyMade) {
    const option = document.createElement("option");
    option.value = clip.code;
    option.innerText = clip.code;
    selectDropdown.append(option);
  }
}
