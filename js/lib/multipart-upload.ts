// Large uploads go directly to storage. Only metadata and signed URLs pass through PHP.
const PART_SIZE = 256 * 1024 ** 2;
const MAX_SIZE = 100 * 1024 ** 3;

type Options = {
  endpoint: string;
  csrf: string;
  host: string;
  signal: AbortSignal;
  progress: (loaded: number) => void;
};

export async function uploadMultipart(
  file: File,
  options: Options,
): Promise<string> {
  let ticket: string | undefined;
  let heartbeat: ReturnType<typeof setInterval> | undefined;
  const request = async (
    action: string,
    extra: Record<string, unknown> = {},
    signal?: AbortSignal,
  ) => {
    const response = await fetch(options.endpoint, {
      method: "POST",
      credentials: "same-origin",
      signal,
      headers: {
        "Content-Type": "application/json",
        "X-CSRF-Token": options.csrf,
      },
      body: JSON.stringify({ action, ticket, ...extra }),
    });
    const data = await response.json();
    if (!response.ok)
      throw new Error(
        typeof data?.result === "string"
          ? data.result
          : "Unable to process upload",
      );
    return data;
  };
  const put = (url: string, blob: Blob, offset: number) =>
    new Promise<void>((resolve, reject) => {
      const xhr = new XMLHttpRequest();
      const abort = () => xhr.abort();
      const finish = (error?: Error) => {
        options.signal.removeEventListener("abort", abort);
        if (error) reject(error);
        else resolve();
      };
      if (options.signal.aborted)
        return reject(new DOMException("Upload cancelled", "AbortError"));
      xhr.open("PUT", url);
      xhr.timeout = 60 * 60 * 1000;
      xhr.upload.onprogress = (event) =>
        options.progress(offset + event.loaded);
      xhr.onload = () =>
        finish(
          xhr.status >= 200 && xhr.status < 300
            ? undefined
            : new Error(`Upload failed with HTTP ${xhr.status}`),
        );
      xhr.onerror = () => finish(new Error("Network error while uploading"));
      xhr.ontimeout = () => finish(new Error("Upload part timed out"));
      xhr.onabort = () =>
        finish(new DOMException("Upload cancelled", "AbortError"));
      options.signal.addEventListener("abort", abort, { once: true });
      xhr.send(blob);
    });
  try {
    if (file.size < 1 || file.size > MAX_SIZE)
      throw new Error("Files must be between 1 byte and 100 GB.");
    // Do not abort initiation: retain its ticket so a cancellation can clean up the new upload.
    const started = await request("start", {
      name: file.name,
      type: file.type,
      size: file.size,
    });
    if (
      typeof started.ticket !== "string" ||
      typeof started.key !== "string" ||
      started.partSize !== PART_SIZE
    )
      throw new Error("Invalid upload service response");
    ticket = started.ticket;
    // Touch the PHP session while a slow part is in flight.
    heartbeat = setInterval(
      () => {
        void request("status").catch(() => undefined);
      },
      5 * 60 * 1000,
    );
    let nextPart = 1;
    while (nextPart <= Math.ceil(file.size / PART_SIZE)) {
      options.signal.throwIfAborted();
      const batch = await request(
        "parts",
        { firstPart: nextPart },
        options.signal,
      );
      if (
        !Array.isArray(batch.parts) ||
        batch.parts.length < 1 ||
        batch.parts.length > 16
      )
        throw new Error("Invalid upload parts");
      for (const part of batch.parts) {
        if (
          part.part !== nextPart ||
          nextPart > Math.ceil(file.size / PART_SIZE)
        )
          throw new Error("Invalid upload part number");
        let url = new URL(part.url);
        if (
          url.protocol !== "https:" ||
          url.hostname !== options.host ||
          url.username ||
          url.password
        )
          throw new Error("Invalid upload destination");
        const offset = (nextPart - 1) * PART_SIZE;
        const chunk = file.slice(
          offset,
          Math.min(offset + PART_SIZE, file.size),
        );
        for (let attempt = 0; ; attempt++) {
          options.signal.throwIfAborted();
          try {
            await put(url.href, chunk, offset);
            break;
          } catch (error) {
            if (options.signal.aborted || attempt >= 2) throw error;
            const refreshed = await request(
              "parts",
              { firstPart: nextPart },
              options.signal,
            );
            if (refreshed.parts?.[0]?.part !== nextPart)
              throw new Error("Invalid upload part");
            url = new URL(refreshed.parts[0].url);
            if (
              url.protocol !== "https:" ||
              url.hostname !== options.host ||
              url.username ||
              url.password
            )
              throw new Error("Invalid upload destination");
          }
        }
        options.progress(Math.min(offset + PART_SIZE, file.size));
        nextPart++;
      }
    }
    options.signal.throwIfAborted();
    let completed;
    for (let attempt = 0; ; attempt++) {
      try {
        completed = await request("complete");
        break;
      } catch (error) {
        if (attempt >= 2) throw error;
      }
    }
    if (completed.key !== started.key)
      throw new Error("Invalid completed upload");
    const [prefix, ...name] = completed.key.split("/");
    return `https://files.interclip.app/${encodeURIComponent(prefix)}/${encodeURIComponent(name.join("/"))}`;
  } catch (error) {
    if (ticket) {
      // Cleanup needs a fresh request even if the transfer's signal has been cancelled.
      await request("abort").catch(() => undefined);
    }
    throw error;
  } finally {
    if (heartbeat) clearInterval(heartbeat);
  }
}
