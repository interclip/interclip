import { alertUser } from "./ui-helpers";
import { createThemeController } from "./lib/theme";
import { foreignLink, pastedCode } from "./lib/clipCode";
import { createCodeHref } from "./lib/pageToken";
import {
  RECENT_CLIPS_CHANGED,
  getRecentlyMadeClipEntries,
  removeDataPrompt,
} from "./lib/recentClips";

// Get the modal
const settingsModal = document.getElementById(
  "settingsModal",
) as HTMLDialogElement;

// Get the button that opens the modal
const btn = document.getElementById("triggerModal")!;

// The form that confirms removing all data
const removeForm = document.getElementById("removeData") as HTMLFormElement;

const removeConfirm = document.getElementById(
  "removeConfirm",
) as HTMLDetailsElement;

const theme = createThemeController(
  settingsModal.querySelectorAll<HTMLInputElement>("input[name=theme]"),
  document.getElementById("darkTheme") as HTMLLinkElement,
);

declare global {
  const isAdmin: boolean;
  const loggedIn: boolean;
  const root: string;
  const appUrl: string;
  const version: string;
}

const adminBar = isAdmin ? document.getElementById("adminbar") : null;
if (isAdmin) {
  if (!adminBar) {
    throw new DOMException("Admin bar not found");
  }

  adminBar.style.display = localStorage.getItem("adminBarVisible") || "flex";
}

function showPaintTimings() {
  if (!isAdmin) {
    return null;
  }

  const paintElement = document.getElementById("load");

  if (!paintElement) return;

  if (window.performance) {
    const { performance } = window;
    const performanceEntries = performance.getEntriesByType("paint");

    performanceEntries.forEach((performanceEntry) => {
      if (performanceEntry.name === "first-contentful-paint") {
        const paintTime = performanceEntry.startTime;
        paintElement.innerText = `Paint: ${Math.round(paintTime)}ms`;
      }
    });
  } else {
    paintElement.style.display = "none";
  }
}

// Native invoker commands also work without JavaScript in supporting browsers.
if (!("commandForElement" in HTMLButtonElement.prototype)) {
  btn.addEventListener("click", () => settingsModal.showModal());
}

// Preserve backdrop dismissal in browsers without closedby="any" support.
if (!("closedBy" in HTMLDialogElement.prototype)) {
  settingsModal.addEventListener("click", (event) => {
    if (event.target !== settingsModal) return;
    const bounds = settingsModal.getBoundingClientRect();
    if (
      event.clientX < bounds.left ||
      event.clientX > bounds.right ||
      event.clientY < bounds.top ||
      event.clientY > bounds.bottom
    )
      settingsModal.close();
  });
}

/* Initialization */

// Count the clips only when asked, so the number is current.
removeConfirm.addEventListener("toggle", () => {
  if (!removeConfirm.open) return;
  document.getElementById("removePrompt")!.textContent = removeDataPrompt(
    getRecentlyMadeClipEntries().length,
  );
});
settingsModal.addEventListener("close", () => {
  removeConfirm.open = false;
});

if (!window["shownConsoleNotice"]) {
  console.log(
    `%c
      ▄▄▄ ▄▄    ▄ ▄▄▄▄▄▄▄ ▄▄▄▄▄▄▄ ▄▄▄▄▄▄   ▄▄▄▄▄▄▄ ▄▄▄     ▄▄▄ ▄▄▄▄▄▄▄ 
      █   █  █  █ █       █       █   ▄  █ █       █   █   █   █       █
      █   █   █▄█ █▄     ▄█    ▄▄▄█  █ █ █ █       █   █   █   █    ▄  █
      █   █       █ █   █ █   █▄▄▄█   █▄▄█▄█     ▄▄█   █   █   █   █▄█ █
      █   █  ▄    █ █   █ █    ▄▄▄█    ▄▄  █    █  █   █▄▄▄█   █    ▄▄▄█
      █   █ █ █   █ █   █ █   █▄▄▄█   █  █ █    █▄▄█       █   █   █    
      █▄▄▄█▄█  █▄▄█ █▄▄▄█ █▄▄▄▄▄▄▄█▄▄▄█  █▄█▄▄▄▄▄▄▄█▄▄▄▄▄▄▄█▄▄▄█▄▄▄█    %c ${version}`,
    "color:#FF9800",
    "color:green;font-weight:bold",
  );
  window["shownConsoleNotice"] = true;
}

if (loggedIn && isAdmin) {
  document.addEventListener("keydown", (e) => {
    if (e.shiftKey && e.key.toLowerCase() === "b") {
      e.preventDefault();
      const displayStatus =
        adminBar!.style.display === "flex" ? "none" : "flex";

      let newColor = "#262626";
      if (displayStatus === "flex") {
        newColor = isStaging ? "#F15922" : "#588D6A";
      }

      document
        .querySelector("meta[name=theme-color]")!
        .setAttribute("content", newColor);
      adminBar!.style.display = displayStatus;
      localStorage.setItem("adminBarVisible", displayStatus);
    }
  });
} else if (loggedIn && !isAdmin) {
  document.addEventListener("keydown", (e) => {
    if (e.shiftKey && e.key.toLowerCase() === "b") {
      e.preventDefault();
      alertUser({
        title: "Permission error",
        text: "Yikes! It seems you have to be an admin to view the admin bar. Want to be an admin? Tweet me @filiptronicek",
        icon: "error",
      });
    }
  });
}

// The form's method="dialog" closes Settings, which returns focus to the cog.
// The toast waits for that, so it shows outside the modal.
removeForm.addEventListener("submit", () => {
  localStorage.clear();
  sessionStorage.clear();
  theme.reset();
  document.dispatchEvent(new Event(RECENT_CLIPS_CHANGED));

  settingsModal.addEventListener(
    "close",
    () =>
      alertUser({
        icon: "success",
        title: "All local data has been deleted",
        toast: true,
      }),
    { once: true },
  );
});

// The receive field keeps only the code from a paste, such as " x7Kq2" or an
// Interclip link. The field's maxlength of 5 would cut a pasted link short, so
// the value is set here, and cut to fit only once the code is taken out. A
// link to another site is not a code, so the form offers to make a clip of it
// instead. The receive page has no script of its own, and this script runs
// before the form exists, so it listens on the document.
const isCodeField = (target: EventTarget | null): target is HTMLInputElement =>
  target instanceof HTMLInputElement && target.id === "code";

const offerClip = (link: string | null) => {
  const offer = document.getElementById("foreignLink");
  if (!offer) return;
  offer.hidden = link === null;
  if (link !== null) {
    offer.querySelector("a")!.href = createCodeHref(root, link);
  }
};

document.addEventListener("paste", (event) => {
  if (!isCodeField(event.target)) return;
  const pasted = event.clipboardData?.getData("text");
  if (pasted === undefined) return;
  event.preventDefault();
  const link = foreignLink(pasted);
  offerClip(link);
  if (link === null)
    event.target.value = pastedCode(pasted, event.target.maxLength);
});

document.addEventListener("input", (event) => {
  if (isCodeField(event.target)) offerClip(null);
});

window.addEventListener("load", () => {
  showPaintTimings();
});
