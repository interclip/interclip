import { FILES_BASE_URL, uploadMultipart } from "./lib/multipart-upload";
import { a11yClick, alertUser } from "./ui-helpers";
import { formatBytes } from "./lib/utils";
import { describeUploadFailure, skippedFilesNote } from "./lib/uploadMessages";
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
    uploadFile(file);
  };
}

// The dialog shows one state at a time; the text inside comes from PHP.
type UploadState = "confirm" | "uploading" | "failed";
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

const showError = async (message: string) => {
  fill("[data-upload-error]", describeUploadFailure(message, lastPercent));
  showState("failed");
};

for (const button of modal.querySelectorAll("[data-upload-start]")) {
  button.addEventListener("click", () => {
    if (selectedFile) uploadFile(selectedFile);
  });
}
modal
  .querySelector("[data-upload-close]")
  ?.addEventListener("click", () => modal.close());
modal.querySelector("[data-upload-choose]")?.addEventListener("click", () => {
  modal.close();
  pickFile();
});

declare global {
  const csrfToken: string;
  const fileUploadHost: string;
  const fileUploadLimit: number;
  let fileOver: boolean;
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

function showCode(data) {
  modal.close();
  submitClip(data);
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
        return (
          uploadUrl.protocol === "https:" &&
          uploadUrl.hostname === fileUploadHost
        );
      }),
    ),
  ),
  fields: catchall(object({ key: string() }), string()),
});

export async function uploadFile(file: File) {
  selectFile(file);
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
      const [prefix, ...key] = fields.key.split("/");
      showCode(
        `${FILES_BASE_URL}/${prefix}/${encodeURIComponent(key.join("/"))}`,
      );
    }
  };

  modal.onclose = () => {
    uploadRequest.abort();
  };

  uploadRequest.open("POST", url);
  uploadRequest.send(formData);
}

function triggerCallback(e: DragEvent | Event, callback: () => {}) {
  if (!callback || typeof callback !== "function") {
    return;
  }

  //@ts-ignore
  if (e.target?.files) {
    //@ts-ignore
    callback.call(null, e.target.files);
    return;
  }
  if (e instanceof DragEvent) {
    if (e.dataTransfer && !e.dataTransfer.files) {
      const urls = new Set<string>();

      // "Borrowed" from https://github.com/thinkverse/draggable/blob/ddb6d6ff23ef80fb60f80d4119586f4b0902e8f5/src/draggable.ts#L40-L46
      for (const item of e.dataTransfer.items) {
        if (["text/uri-list", "text/plain"].includes(item.type)) {
          urls.add(e.dataTransfer.getData("URL"));
          continue;
        }
      }

      const firstURL = urls.values().next().value;
      if ([...urls].length !== 0 && firstURL && firstURL !== "") {
        submitClip(firstURL);
        return;
      }
    }

    if (e.dataTransfer) {
      const files = e.dataTransfer.files;
      if (files.length > 0) {
        callback.call(null, files);
      }
    }
  } else {
    alertUser({
      title: "Something has gone wrong",
      text: "Please selecting your file again",
      icon: "error",
    });
  }
}

window.fileOver = false;

function makeDroppable(element: HTMLElement, callback: any) {
  const input = document.createElement("input");
  input.setAttribute("type", "file");
  input.setAttribute("multiple", "false");
  input.style.display = "none";
  input.addEventListener("change", (e) => {
    triggerCallback(e, callback);
  });
  element.appendChild(input);
  pickFile = () => {
    input.value = "";
    input.click();
  };

  element.addEventListener("dragover", (e: DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    fileOver = true;
    if (dropzone) {
      dropzone.classList.add("dragover");
    }
    element.classList.add("dragover");
  });

  element.addEventListener("dragleave", (e: DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    fileOver = false;
    setInterval(() => {
      if (!fileOver) {
        element.classList.remove("dragover");
        if (dropzone) {
          dropzone.classList.remove("dragover");
        }
      }
    }, 100);
  });

  element.addEventListener("dragend", (e: DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    fileOver = false;
    setInterval(() => {
      if (!fileOver) {
        element.classList.remove("dragover");
        if (dropzone) {
          dropzone.classList.remove("dragover");
        }
      }
    }, 100);
  });

  element.addEventListener("drop", (e: DragEvent) => {
    e.preventDefault();
    e.stopPropagation();
    fileOver = false;
    element.classList.remove("dragover");
    triggerCallback(e, callback);
  });

  if (dropzone) {
    dropzone.onclick = () => pickFile();
  }
}

makeDroppable(document.body, (files: FileList) => {
  dropzone?.classList.remove("dragover");
  confirmUpload(files);
});

document.onpaste = (event) => {
  const files = Array.from(event.clipboardData?.items ?? [])
    .filter((item) => item.kind === "file")
    .map((item) => item.getAsFile())
    .filter((file): file is File => file !== null);
  confirmUpload(files);
};
