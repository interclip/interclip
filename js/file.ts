import { fileDownloadUrl, uploadMultipart } from "./lib/multipart-upload";
import { a11yClick } from "./ui-helpers";
import { dragKind, droppedLink } from "./lib/drop";
import { formatBytes } from "./lib/utils";
import { describeUploadFailure, skippedFilesNote } from "./lib/uploadMessages";
import { createCodeHref, pageTokenExpired } from "./lib/pageToken";
import { bindCopyButtons } from "./lib/copy";
import {
  catchall,
  object,
  pipe,
  refine,
  string,
  url as urlSchema,
} from "zod/mini";

const modal = document.getElementById("modal") as HTMLDialogElement;
const dropzone = document.getElementById("dropzone");
const cancelUploadButton = document.getElementById(
  "cancel-upload",
) as HTMLButtonElement;
const gistForm = document.getElementById("gist") as HTMLFormElement | null;

if (gistForm) {
  gistForm.onsubmit = async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target as HTMLFormElement);
    const entries = formData.entries();
    const { data } = Object.fromEntries(entries);

    const type = "text/plain;charset=utf-8";
    const blob = new Blob([data], { type });
    const file = new File([blob], "clip.txt", {
      type,
    });
    selectFile(file);
    uploadFile(file);
  };
}

// The dialog shows one state at a time; the text inside comes from PHP.
type UploadState = "confirm" | "uploading" | "failed" | "nocode";
let selectedFile: File | null = null;
let lastPercent = 0;
let pickFile = () => {};

const fill = (selector: string, text: string) => {
  for (const el of modal.querySelectorAll<HTMLElement>(selector)) {
    el.textContent = text;
  }
};

const showState = (state: UploadState) => {
  modal.dataset.state = state;
  modal.setAttribute("aria-labelledby", `upload-title-${state}`);
  if (!modal.open) modal.showModal();
};

const selectFile = (file: File, skipped = 0) => {
  selectedFile = file;
  fill("[data-upload-name]", file.name);
  fill("[data-upload-size]", formatBytes(file.size, 1));
  fill("[data-upload-skipped]", skippedFilesNote(skipped));
};

const confirmUpload = (files: ArrayLike<File>) => {
  const [file, ...others] = Array.from(files);
  if (!file) return;
  selectFile(file, others.length);
  showState("confirm");
};

// A file picked or dropped on the upload page was chosen for uploading, so it
// starts without asking. Pastes, and drops on other pages, ask first.
const startUpload = (files: ArrayLike<File>) => {
  const [file, ...others] = Array.from(files);
  if (!file) return;
  selectFile(file, others.length);
  uploadFile(file);
};
const takeFiles = dropzone ? startUpload : confirmUpload;

const showError = async (message: string) => {
  fill("[data-upload-error]", describeUploadFailure(message, lastPercent));
  showState("failed");
};

for (const button of modal.querySelectorAll("[data-upload-start]")) {
  button.addEventListener("click", () => {
    if (selectedFile) uploadFile(selectedFile);
  });
}
// Only the Cancel upload button stops an upload: Esc does not, and leaving
// the page asks first.
const uploading = () => modal.open && modal.dataset.state === "uploading";
modal.addEventListener("cancel", (event) => {
  if (uploading()) event.preventDefault();
});
window.addEventListener("beforeunload", (event) => {
  if (uploading()) event.preventDefault();
});

modal
  .querySelector("[data-upload-close]")
  ?.addEventListener("click", () => modal.close());
modal.querySelector("[data-upload-choose]")?.addEventListener("click", () => {
  modal.close();
  pickFile();
});

declare global {
  const csrfToken: string;
  const csrfTokenExpiresIn: number;
  const fileUploadOrigin: string | null;
  const fileUploadLimit: number;
}

const submitClip = (url: string) => {
  const form = document.createElement("form");
  form.action = `${root}/set`;
  form.method = "POST";
  form.style.display = "none";

  const csrfInput = document.createElement("input");
  csrfInput.name = "token";
  csrfInput.value = csrfToken;

  const urlInput = document.createElement("input");
  urlInput.name = "input";
  urlInput.value = url;

  form.appendChild(csrfInput);
  form.appendChild(urlInput);

  document.body.appendChild(form);
  form.submit();
};

const registerDomAction = (el: HTMLElement, callback: () => any) => {
  el.onclick = () => {
    callback();
  };

  el.onkeydown = (e) => {
    if (a11yClick(e)) {
      callback();
    }
  };
};

const pageLoadedAt = Date.now();
bindCopyButtons(modal);

// Turns the uploaded file into a clip. If the page's token has run out, saving
// would fail, so the dialog offers a fresh page with the link instead.
function showCode(url: string) {
  modal.onclose = null;
  if (pageTokenExpired(csrfTokenExpiresIn, pageLoadedAt)) {
    modal.querySelector<HTMLAnchorElement>("[data-upload-create]")!.href =
      createCodeHref(root, url);
    modal.querySelector<HTMLButtonElement>("[data-copy]")!.dataset.copy = url;
    showState("nocode");
    return;
  }
  modal.close();
  submitClip(url);
}

const progressBar = document.getElementById(
  "progressBar",
) as HTMLProgressElement;
const fileProgress = document.getElementById(
  "file-progress",
) as HTMLSpanElement;
const updatePercentage = (percentage = 0) => {
  lastPercent = Math.round(percentage);
  progressBar.value = lastPercent;
  fill("[data-upload-percent]", `${lastPercent}%`);
};

const showBytes = (loaded: number, total: number) => {
  fileProgress.textContent = `${formatBytes(loaded, 1)} of ${formatBytes(total, 1)}`;
};

const presignedUploadSchema = object({
  url: pipe(
    urlSchema(),
    string().check(
      refine((url) => {
        const uploadUrl = new URL(url);
        return uploadUrl.origin === fileUploadOrigin;
      }),
    ),
  ),
  fields: catchall(object({ key: string() }), string()),
});

/** Uploads a file that selectFile() has already put in the dialog. */
export async function uploadFile(file: File) {
  updatePercentage(0);
  fileProgress.textContent = "Preparing upload";
  if (file.size < 1 || file.size > fileUploadLimit) {
    return await showError(
      `Files must be between 1 byte and ${formatBytes(fileUploadLimit)}.`,
    );
  }
  showState("uploading");
  if (file.size > 1024 ** 3) {
    const controller = new AbortController();
    registerDomAction(cancelUploadButton, () => controller.abort());
    modal.onclose = () => controller.abort();
    try {
      const url = await uploadMultipart(file, {
        endpoint: `${root}/api/file`,
        csrf: csrfToken,
        signal: controller.signal,
        progress: (loaded) => {
          updatePercentage((loaded / file.size) * 100);
          showBytes(loaded, file.size);
        },
      });
      modal.onclose = null;
      showCode(url);
    } catch (error) {
      if (controller.signal.aborted) modal.close();
      else
        await showError(
          error instanceof Error ? error.message : "Upload failed",
        );
    }
    return;
  }
  const controller = new AbortController();
  const { signal } = controller;

  registerDomAction(cancelUploadButton, () => {
    controller.abort();
  });

  modal.onclose = () => {
    controller.abort();
  };

  const uploadUrlResponse = await fetch(`${root}/api/file`, {
    method: "POST",
    credentials: "same-origin",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": csrfToken,
    },
    body: JSON.stringify({
      name: file.name,
      type: file.type,
      size: file.size,
    }),
    signal,
  }).catch((e) => {
    if (!signal.aborted) {
      showError(e instanceof Error ? e.message : "Network Error");
    }
  });

  if (!uploadUrlResponse) {
    if (signal.aborted) modal.close();
    return;
  }

  // Upload the file to the presigned URL
  if (!uploadUrlResponse.ok) {
    switch (uploadUrlResponse.status) {
      case 404:
        return await showError("API Endpoint not found");
      case 413:
        return await showError((await uploadUrlResponse.json()).result);
      case 500:
        return await showError(
          "The server failed to initiate the upload. Please try again later",
        );
      case 503:
        return await showError((await uploadUrlResponse.json()).result);
    }

    return await showError(await uploadUrlResponse.text());
  }

  const presignedUpload = presignedUploadSchema.safeParse(
    await uploadUrlResponse.json().catch(() => null),
  );
  if (!presignedUpload.success) {
    return await showError(
      "The upload service returned an invalid destination",
    );
  }

  const { url, fields } = presignedUpload.data;
  const formData = new FormData();

  Object.entries({ ...fields, file }).forEach(([key, value]) => {
    formData.append(key, value);
  });

  const uploadRequest = new XMLHttpRequest();

  uploadRequest.upload.onprogress = (event) => {
    updatePercentage((event.loaded / event.total) * 100);
    showBytes(event.loaded, event.total);
  };
  uploadRequest.upload.onloadstart = () => {
    registerDomAction(cancelUploadButton, () => uploadRequest.abort());
  };

  uploadRequest.onerror = async () => {
    await showError("Network Error");
  };

  uploadRequest.onabort = async () => {
    console.warn("Upload Aborted");
    modal.close();
  };

  uploadRequest.onload = () => {
    const { status } = uploadRequest;
    if (status >= 400) {
      showError(`Upload failed with HTTP ${status}`);
    } else {
      showCode(fileDownloadUrl(fields.key));
    }
  };

  modal.onclose = () => {
    uploadRequest.abort();
  };

  uploadRequest.open("POST", url);
  uploadRequest.send(formData);
}

// Dragging a file or link over the page shows an overlay; dropping it anywhere
// on the page takes it.
const overlay = document.getElementById("dropOverlay");
const clipInput = document.getElementById(
  "search-input",
) as HTMLInputElement | null;
const accepts = {
  files: overlay?.querySelector('[data-for="file"]') != null,
  links: clipInput !== null,
};

// Browsers report leaving the page unreliably, so the overlay also hides
// once dragover events (sent every few hundred ms) stop arriving.
let hideTimer = 0;
const hideOverlay = () => {
  window.clearTimeout(hideTimer);
  if (!overlay) return;
  overlay.hidden = true;
  delete overlay.dataset.kind;
};

const currentDrag = (event: DragEvent) =>
  overlay
    ? dragKind(Array.from(event.dataTransfer?.types ?? []), accepts)
    : null;

// Any drag the page takes is accepted everywhere on it, not only on the
// overlay, so a drop never falls through to the browser opening the link.
const onDragOver = (event: DragEvent) => {
  const kind = currentDrag(event);
  if (!kind) {
    // A file dropped anywhere else must not replace the page.
    if (event.dataTransfer?.types.includes("Files")) {
      event.preventDefault();
      event.dataTransfer.dropEffect = "none";
    }
    return;
  }
  event.preventDefault();
  if (event.dataTransfer) event.dataTransfer.dropEffect = "copy";
  overlay!.dataset.kind = kind;
  overlay!.hidden = false;
  window.clearTimeout(hideTimer);
  hideTimer = window.setTimeout(hideOverlay, 500);
};
window.addEventListener("dragenter", onDragOver);
window.addEventListener("dragover", onDragOver);

window.addEventListener("dragleave", (event) => {
  // relatedTarget is null when the pointer leaves the window.
  if (event.relatedTarget === null) hideOverlay();
});

window.addEventListener("drop", (event) => {
  const kind = currentDrag(event);
  hideOverlay();
  if (!kind) {
    if (event.dataTransfer?.types.includes("Files")) event.preventDefault();
    return;
  }
  event.preventDefault();
  const data = event.dataTransfer!;
  if (kind === "file") {
    takeFiles(data.files);
  } else if (clipInput) {
    const link = droppedLink((type) => data.getData(type));
    if (!link) return;
    clipInput.value = link;
    clipInput.focus();
  }
});

// The drop area opens the file picker.
const fileInput = document.createElement("input");
fileInput.type = "file";
fileInput.hidden = true;
fileInput.addEventListener("change", () => {
  if (fileInput.files) takeFiles(fileInput.files);
});
document.body.append(fileInput);
pickFile = () => {
  fileInput.value = "";
  fileInput.click();
};
if (dropzone) dropzone.onclick = () => pickFile();

document.onpaste = (event) => {
  const files = Array.from(event.clipboardData?.items ?? [])
    .filter((item) => item.kind === "file")
    .map((item) => item.getAsFile())
    .filter((file): file is File => file !== null);
  confirmUpload(files);
};
