import { alertUser } from "./ui-helpers";
import "dark-mode-toggle";
import type { ColorScheme } from "dark-mode-toggle";

// Get the modal
const settingsModal = document.getElementById(
  "settingsModal",
) as HTMLDialogElement;
const darkModeToggle = document.querySelector("dark-mode-toggle")!;

// Get the button that opens the modal
const btn = document.getElementById("triggerModal")!;

// The delete data button
const removeBtn = document.getElementById("removeData")!;

// Get the toggle checkbox
const colorSchemePreference = document.getElementById(
  "slct",
) as HTMLInputElement;

// Get the system value
const systemOpt = document.getElementById("systemOption") as HTMLInputElement;

const userAgent = navigator.userAgent.toLowerCase();

const isTablet =
  /(ipad|tablet|(android(?!.*mobile))|(windows(?!.*phone)(.*touch))|kindle|playbook|silk|(puffin(?!.*(IP|AP|WP))))/.test(
    userAgent,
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

const isPhone = !isTablet
  ? "ontouchstart" in document.documentElement &&
    /mobi/i.test(navigator.userAgent)
  : false;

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

if (colorSchemePreference) {
  colorSchemePreference.addEventListener("change", () => {
    if (!darkModeToggle) {
      throw new DOMException("Dark mode toggle does not exist");
    }

    if (colorSchemePreference.value === "system") {
      const isDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
      darkModeToggle.mode = isDark ? "dark" : "light";
      localStorage.removeItem("dark-mode-toggle");
    } else {
      darkModeToggle.mode = colorSchemePreference.value as ColorScheme;
      localStorage.setItem("dark-mode-toggle", colorSchemePreference.value);
    }
  });
}

/* Initialization */

systemOpt.innerText = systemOpt.innerText += ` ${
  isTablet ? "📱" : isPhone ? "📱" : "💻"
}`;

const updateOptions = () => {
  colorSchemePreference.value =
    localStorage.getItem("dark-mode-toggle") || "system";
};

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
  const userGreeting = document.getElementById("user-greet");
  const logoutButton = document.getElementById("logout-button");

  if (userGreeting && logoutButton) {
    userGreeting.addEventListener("focusin", () => {
      // Shift focus from itself to Log out action button
      logoutButton.focus();
      logoutButton.style.display = "inline-block";
      userGreeting.tabIndex = -1;
    });

    logoutButton.addEventListener("blur", () => {
      userGreeting.tabIndex = 0;
      logoutButton.style.display = ""; // Reset display back to being hidden
    });
  }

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

removeBtn.onclick = () => {
  const isDark = window.matchMedia("(prefers-color-scheme: dark)").matches;
  localStorage.clear();
  sessionStorage.clear();
  updateOptions();
  darkModeToggle.mode = isDark ? "dark" : "light";

  // SweetAlert is outside the browser top layer; close settings first.
  settingsModal.close();
  alertUser({
    icon: "success",
    title: "All local data has been deleted",
    showConfirmButton: false,
    timer: 1700,
  });
};

(document.getElementById("settingsControls") as HTMLFieldSetElement).disabled =
  false;

window.addEventListener("load", () => {
  showPaintTimings();
  updateOptions(); // Rerender the option values
});
