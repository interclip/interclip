import { describeFileStats, loadFileStats } from "./lib/fileStats";

declare const root: string;

const filesSpan = document.getElementById("files");
const filesSizeSpan = document.getElementById("filesize");

if (filesSpan && filesSizeSpan) {
  loadFileStats(
    (url, init) => fetch(url, init),
    localStorage,
    Date.now(),
    root,
  ).then((stats) => {
    const { files, size, average } = describeFileStats(stats);
    filesSpan.textContent = files;
    filesSizeSpan.textContent = size;
    if (average) filesSizeSpan.title = average;
    filesSpan.classList.toggle("is-muted", !stats);
    filesSizeSpan.classList.toggle("is-muted", !stats);
    document.getElementById("filesNote")!.hidden = !!stats;
  });
}
