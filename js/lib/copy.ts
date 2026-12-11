import { alertUser } from "../ui-helpers";

// Copy buttons carry their text in data-copy, rendered by PHP. They are
// marked .js-only so they stay hidden when scripts are off.
export function bindCopyButtons(root: ParentNode = document) {
  for (const button of root.querySelectorAll<HTMLButtonElement>(
    "button[data-copy]",
  )) {
    button.addEventListener("click", async () => {
      await navigator.clipboard.writeText(button.dataset.copy ?? "");
      await alertUser({
        toast: true,
        icon: "success",
        title: "Copied to clipboard",
      });
    });
  }
}
