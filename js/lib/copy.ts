import { alertUser } from "../ui-helpers";

// Copy buttons carry their text in data-copy, rendered by PHP. They are
// marked .js-only so they stay hidden when scripts are off.
export function bindCopyButtons(root: ParentNode = document) {
  for (const button of root.querySelectorAll<HTMLButtonElement>(
    "button[data-copy]",
  )) {
    button.addEventListener("click", async () => {
      try {
        await navigator.clipboard.writeText(button.dataset.copy ?? "");
      } catch {
        // The browser can refuse, for example without permission or focus.
        await alertUser({
          toast: true,
          icon: "error",
          title: "Couldn't copy to clipboard",
        });
        return;
      }
      await alertUser({
        toast: true,
        icon: "success",
        title: "Copied to clipboard",
      });
    });
  }
}
