import { createToastTimer } from "./lib/toast-timer";

export interface AlertOptions {
  title: string;
  text?: string;
  icon?: "success" | "error";
  toast?: boolean;
}

// Keep this DOM-based: menu and page scripts bundle this helper separately.
const dismissEvent = "interclip:dismiss-alert";

export const alertUser = async (opts: AlertOptions, reload = false) => {
  await new Promise<void>((resolve) => {
    const className = opts.toast ? "interclip-toast" : "interclip-dialog";
    document
      .querySelector(`.${className}:not([data-dismissing])`)
      ?.dispatchEvent(new Event(dismissEvent));

    const surface = document.createElement(opts.toast ? "div" : "dialog");
    surface.className = `interclip-alert ${className}`;
    if (opts.toast && !opts.text)
      surface.classList.add("interclip-toast--title-only");
    const id = `interclip-alert-${crypto.randomUUID()}`;
    const title = document.createElement("h2");
    title.id = `${id}-title`;
    title.textContent = opts.title;
    surface.setAttribute("aria-labelledby", title.id);

    if (opts.icon) {
      const icon = document.createElement("span");
      icon.className = `interclip-alert__icon interclip-alert__icon--${opts.icon}`;
      icon.setAttribute("aria-hidden", "true");
      icon.textContent = opts.icon === "success" ? "✓" : "!";
      surface.append(icon);
    }
    surface.append(title);

    if (opts.text) {
      const message = document.createElement("p");
      message.id = `${id}-message`;
      message.textContent = opts.text;
      surface.setAttribute("aria-describedby", message.id);
      surface.append(message);
    }

    const previousFocus = document.activeElement as HTMLElement | null;
    let toastTimer: ReturnType<typeof createToastTimer> | undefined;
    let announcementTimer: ReturnType<typeof setTimeout> | undefined;
    const onVisibilityChange = () => {
      if (document.hidden) toastTimer?.pause("hidden");
      else toastTimer?.resume("hidden");
    };
    let settled = false;
    let replaced = false;
    const finish = () => {
      if (settled) return;
      settled = true;
      toastTimer?.dispose();
      clearTimeout(announcementTimer);
      document.removeEventListener("visibilitychange", onVisibilityChange);
      const remove = () => {
        const restoreFocus =
          opts.toast && surface.contains(document.activeElement);
        if (surface instanceof HTMLDialogElement && surface.open)
          surface.close();
        surface.remove();
        if (restoreFocus && previousFocus?.isConnected) previousFocus.focus();
        resolve();
      };
      if (
        opts.toast &&
        !replaced &&
        !window.matchMedia("(prefers-reduced-motion: reduce)").matches
      ) {
        surface.setAttribute("data-dismissing", "");
        setTimeout(remove, 150);
      } else {
        remove();
      }
    };
    surface.addEventListener(
      dismissEvent,
      () => {
        replaced = true;
        finish();
      },
      { once: true },
    );

    if (opts.toast) {
      const dismiss = document.createElement("button");
      dismiss.type = "button";
      dismiss.className = "interclip-alert__dismiss";
      dismiss.setAttribute("aria-label", "Dismiss notification");
      dismiss.textContent = "×";
      dismiss.addEventListener("click", finish);
      surface.append(dismiss);
      surface.addEventListener("keydown", (event) => {
        if (event.key === "Escape") {
          event.stopPropagation();
          finish();
        }
      });
      toastTimer = createToastTimer(finish);
      surface.addEventListener("pointerenter", () =>
        toastTimer?.pause("hover"),
      );
      surface.addEventListener("pointerleave", () =>
        toastTimer?.resume("hover"),
      );
      surface.addEventListener("focusin", () => toastTimer?.pause("focus"));
      surface.addEventListener("focusout", (event) => {
        if (!surface.contains(event.relatedTarget as Node | null))
          toastTimer?.resume("focus");
      });
      document.addEventListener("visibilitychange", onVisibilityChange);
      onVisibilityChange();

      // The empty live region exists before its text changes, including on
      // repeat copies. Keep its last status available after the visual toast fades.
      let status = document.getElementById("interclip-status");
      if (!status) {
        status = document.createElement("div");
        status.id = "interclip-status";
        status.className = "interclip-status";
        status.setAttribute("role", "status");
        status.setAttribute("aria-atomic", "true");
        document.body.append(status);
      }
      status.textContent = "";
      announcementTimer = setTimeout(() => {
        status.textContent = [opts.title, opts.text].filter(Boolean).join(". ");
      }, 50);
    } else {
      const dialog = surface as HTMLDialogElement;
      dialog.addEventListener("close", finish, { once: true });
      dialog.addEventListener("cancel", (event) => {
        event.preventDefault();
        finish();
      });
      const confirm = document.createElement("button");
      confirm.type = "button";
      confirm.className = "interclip-alert__confirm";
      confirm.textContent = "OK";
      confirm.autofocus = true;
      confirm.addEventListener("click", finish);
      surface.append(confirm);
    }

    document.body.append(surface);
    if (surface instanceof HTMLDialogElement) surface.showModal();
    if (opts.toast && surface.matches(":hover")) toastTimer?.pause("hover");
  });
  if (reload) location.reload();
};

export function a11yClick(event: KeyboardEvent) {
  if (event.type === "keydown") {
    if (event.code === "Space" || event.code === "Enter") {
      return true;
    }
  } else {
    return false;
  }
}
