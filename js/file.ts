import { uploadMultipart } from "./lib/multipart-upload";
import { a11yClick, alertUser } from "./menu";
import { formatBytes } from "./lib/utils";
import { initTabs } from "./lib/tabs";
import {
  catchall,
  object,
  pipe,
  refine,
  string,
  url as urlSchema,
} from "zod/mini";

const modal = document.getElementById("modal") as HTMLDialogElement;
const dropzone = document.getElementById("dropzone") as HTMLDivElement | null;
const storageProvider = document.getElementById(
  "provider",
) as HTMLSelectElement;
const cancelUploadButton = document.getElementById(
  "cancel-upload",
) as HTMLSpanElement;
const gistForm = document.getElementById("gist") as HTMLFormElement | null;

if (gistForm) {
  gistForm.onsubmit = async (e) => {
    e.preventDefault();

    if (!e.target) return await showError("Huh");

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

const showError = async (message: string) => {
  modal.close();
  await alertUser({
    title: "Something's went wrong",
    text: message,
    icon: "error",
  });
};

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
const percentages: NodeListOf<HTMLSpanElement> =
  document.querySelectorAll(".percentage-bar");

/**
 * This function makes sure that the percentage text is always overlayed over the progress bar
 */
const updatePercentage = (percentage = 0) => {
  percentage = Math.round(percentage);
  progressBar.value = percentage;

  percentages[1].style.clipPath = `inset(0 0 0 ${percentage}%)`;
  for (const el of percentages) {
    el.innerText = percentage + "%";
    el.style.top =
      progressBar.offsetTop +
      progressBar.offsetHeight / 2 -
      el.offsetHeight / 2 +
      "px";
    el.style.left =
      progressBar.offsetLeft +
      progressBar.offsetWidth / 2 -
      el.offsetWidth / 2 +
      "px";
  }
};

const setProgressElementsVisibility = (visibility: "visible" | "hidden") => {
  progressBar.style.visibility = visibility;
  percentages.forEach(
    (percentage) => (percentage.style.visibility = visibility),
  );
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
  if (file.size < 1 || file.size > fileUploadLimit) {
    return await showError(
      `Files must be between 1 byte and ${formatBytes(fileUploadLimit)}.${loggedIn ? "" : " Sign in to upload files up to 100 GB."}`,
    );
  }
  if (file.size > 1024 ** 3) {
    const controller = new AbortController();
    modal.showModal();
    setProgressElementsVisibility("visible");
    updatePercentage(0);
    fileProgress.innerText = "Preparing upload";
    registerDomAction(cancelUploadButton, () => controller.abort());
    modal.onclose = () => controller.abort();
    try {
      const url = await uploadMultipart(file, {
        endpoint: `${root}/api/file`,
        csrf: csrfToken,
        host: fileUploadHost,
        signal: controller.signal,
        progress: (loaded) => {
          updatePercentage((loaded / file.size) * 100);
          fileProgress.innerText = `${formatBytes(loaded)} / ${formatBytes(file.size)}`;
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
  const formData = new FormData();
  formData.append("uploaded_file", file);

  modal.showModal();

  if (
    storageProvider &&
    storageProvider.value === "ipfs"
    // todo(ft): uncomment when IPFS works again || localStorage.getItem("fileServer") === "ipfs"
  ) {
    // The progress bar is not available for the fetch request, so hide the progress bar
    setProgressElementsVisibility("hidden");
    //percentage.innerText = "Uploading to IPFS....";

    let providerEndpoint = "https://ipfs.interclip.app";

    if (file.type.match(new RegExp("video/.{1,10}"))) {
      // If the file is a video, don't use Cloudflare, because it blocks it
      providerEndpoint = "https://ipfs.io";
    }

    // Use fetch to upload to IPFS
    fetch("https://ipfs.infura.io:5001/api/v0/add", {
      method: "post",
      body: formData,
    })
      .then((res) => {
        return res.json();
      })
      .then((obj) => {
        submitClip(
          `${providerEndpoint}/ipfs/${obj.Hash}?filename=${encodeURIComponent(
            file.name,
          )}`,
        );
      });
  } else {
    setProgressElementsVisibility("hidden");
    fileProgress.innerText = "Preparing upload";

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
      showError(e instanceof Error ? e.message : "Network Error");
    });

    if (!uploadUrlResponse) {
      modal.close();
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
      fileProgress.innerText = `${formatBytes(event.loaded)} / ${formatBytes(
        event.total,
      )}`;
    };
    uploadRequest.upload.onloadstart = () => {
      registerDomAction(cancelUploadButton, () => uploadRequest.abort());
      setProgressElementsVisibility("visible");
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
          `https://files.interclip.app/${prefix}/${encodeURIComponent(key.join("/"))}`,
        );
      }
    };

    modal.onclose = () => {
      uploadRequest.abort();
    };

    uploadRequest.open("POST", url);
    uploadRequest.send(formData);
  }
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
    dropzone.onclick = () => {
      input.value = "";
      input.click();
    };

    dropzone.onkeydown = (event) => {
      if (a11yClick(event)) {
        input.value = "";
        input.click();
      }
    };
  }
}

makeDroppable(document.body, async (files: File[]) => {
  if (dropzone) {
    dropzone.classList.remove("dragover");
  }

  const [file] = files;

  if (file.type.startsWith("image/")) {
    const image = new Image(200);
    image.src = URL.createObjectURL(file);
  }

  const fileNameElement = document.createElement("p");
  fileNameElement.innerText = file.name;

  updatePercentage(0);

  uploadFile(file);
});

document.onpaste = (event) => {
  const items = event.clipboardData?.items;
  if (!items) return;
  for (const item of items) {
    if (item.kind === "file") {
      const blob = item.getAsFile();
      uploadFile(blob!);
    }
  }
};

(() => {
  if (storageProvider) {
    const preferredDestination = localStorage.getItem("fileServer") || "iclip";
    const selectedOption = [...storageProvider.options].find(
      (e) => e.value === preferredDestination,
    );

    if (!selectedOption) {
      return;
    }

    const optionAllowed = selectedOption.getAttribute("disabled") === null;

    if (optionAllowed) {
      storageProvider.value = preferredDestination;
    }
  }
})();

updatePercentage();

if (dropzone) {
  initTabs();
}
