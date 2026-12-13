import { bindCopyButtons } from "./lib/copy";
import { loadTextPreview } from "./lib/textPreview";

bindCopyButtons();

// A text clip shows its text in place of the file card once it has loaded.
const textClip = document.getElementById("textClip");
if (textClip) showTextClip(textClip);

async function showTextClip(card: HTMLElement) {
  const preview = await loadTextPreview(
    card.dataset.textSrc!,
    Number(card.dataset.textLimit),
  );
  if (!preview) return;

  card.querySelector("textarea")!.value = preview.text;
  const copy = card.querySelector<HTMLButtonElement>("[data-text-copy]")!;
  if (preview.truncated) {
    // Copying part of the text would pass for all of it.
    copy.remove();
    card.querySelector<HTMLElement>("[data-text-truncated]")!.hidden = false;
    card
      .querySelector("[data-text-download]")!
      .classList.add("button--primary");
  } else {
    copy.dataset.copy = preview.text;
  }
  card.hidden = false;
  document.getElementById("clipCard")!.hidden = true;
}
