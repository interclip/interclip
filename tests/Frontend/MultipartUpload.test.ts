import { afterEach, expect, test, vi } from "vitest";
import { uploadMultipart } from "../../js/lib/multipart-upload";

afterEach(() => vi.unstubAllGlobals());

const partSize = 256 * 1024 ** 2;

function setup(
  size: number,
  { failPart = false, loseCompletion = false, abortOnPut = false } = {},
) {
  vi.stubGlobal("publicFilesBase", "https://files.interclip.app");
  const controller = new AbortController();
  const calls: { action: string; firstPart?: number }[] = [];
  const puts: { method: string; url: string; size: number }[] = [];
  const progress: number[] = [];
  let failed = false;
  let lost = false;
  vi.stubGlobal("fetch", async (_: string, options: RequestInit) => {
    const body = JSON.parse(options.body as string);
    calls.push(body);
    if (body.action === "start")
      return Response.json({
        ticket: "a".repeat(64),
        key: "fnrandom/file.bin",
        partSize,
      });
    if (body.action === "parts") {
      const parts = [];
      for (
        let part = body.firstPart;
        part < body.firstPart + 16 && part <= Math.ceil(size / partSize);
        part++
      ) {
        parts.push({ part, url: `https://storage.example/part-${part}` });
      }
      return Response.json({ parts });
    }
    if (body.action === "complete") {
      if (loseCompletion && !lost) {
        lost = true;
        throw new Error("Lost response");
      }
      return Response.json({ key: "fnrandom/file.bin" });
    }
    return Response.json({ aborted: true });
  });
  vi.stubGlobal(
    "XMLHttpRequest",
    class {
      method = "";
      url = "";
      status = 0;
      onload = () => {};
      onerror = () => {};
      onabort = () => {};
      upload = { onprogress: (_: { loaded: number }) => {} };
      open(method: string, url: string) {
        this.method = method;
        this.url = url;
      }
      send(blob: Blob) {
        puts.push({ method: this.method, url: this.url, size: blob.size });
        if (abortOnPut) {
          controller.abort();
          return;
        }
        if (failPart && !failed) {
          failed = true;
          this.onerror();
          return;
        }
        this.upload.onprogress({ loaded: blob.size });
        this.status = 200;
        this.onload();
      }
      abort() {
        this.onabort();
      }
    },
  );
  const file = {
    name: "file.bin",
    type: "",
    size,
    slice: (start: number, end: number) => ({ size: end - start }),
  } as File;
  const options = {
    endpoint: "/api/file",
    csrf: "csrf",
    signal: controller.signal,
    progress: (loaded: number) => progress.push(loaded),
  };
  return { file, options, calls, puts, progress };
}

test("uploads the full 100 GiB boundary as 400 bounded parts without allocating file contents", async () => {
  const state = setup(100 * 1024 ** 3);
  expect(await uploadMultipart(state.file, state.options)).toBe(
    "https://files.interclip.app/fnrandom/file.bin",
  );
  expect(state.puts).toHaveLength(400);
  expect(
    state.puts.every((part) => part.size === partSize && part.method === "PUT"),
  ).toBe(true);
  expect(state.progress.at(-1)).toBe(state.file.size);
  expect(state.calls.filter((call) => call.action === "parts")).toHaveLength(
    25,
  );
});

test("refreshes a failed part signature and retries a lost completion response", async () => {
  const state = setup(partSize + 1, { failPart: true, loseCompletion: true });
  await uploadMultipart(state.file, state.options);
  expect(state.puts.map((part) => part.size)).toEqual([partSize, partSize, 1]);
  expect(state.calls.filter((call) => call.action === "parts")).toHaveLength(2);
  expect(state.calls.filter((call) => call.action === "complete")).toHaveLength(
    2,
  );
});

test("cancellation aborts the transfer and requests server-side cleanup", async () => {
  const state = setup(partSize, { abortOnPut: true });
  await expect(
    uploadMultipart(state.file, state.options),
  ).rejects.toMatchObject({ name: "AbortError" });
  expect(state.calls.at(-1)?.action).toBe("abort");
  expect(state.calls.some((call) => call.action === "complete")).toBe(false);
});

test("rejects one byte above the account limit before requesting a grant", async () => {
  const state = setup(100 * 1024 ** 3 + 1);
  await expect(uploadMultipart(state.file, state.options)).rejects.toThrow(
    /100 GB/,
  );
  expect(state.calls).toHaveLength(0);
});
