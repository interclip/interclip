import { afterEach, expect, test, vi } from "vitest";
import { loadTextPreview } from "../../js/lib/textPreview";

afterEach(() => vi.unstubAllGlobals());

const CLIP_URL = "https://files.interclip.app/fn0a/clip.txt";

const stubFetch = (respond: () => Promise<Response>) => {
  const fetch = vi.fn(respond);
  vi.stubGlobal("fetch", fetch);
  return fetch;
};

test("asks for one byte past the limit to learn whether there is more", async () => {
  const fetch = stubFetch(
    async () => new Response("Eggs\nmilk", { status: 206 }),
  );
  expect(await loadTextPreview(CLIP_URL, 64)).toEqual({
    text: "Eggs\nmilk",
    truncated: false,
  });
  expect(fetch).toHaveBeenCalledWith(CLIP_URL, {
    headers: { Range: "bytes=0-64" },
  });
});

test("marks long text as truncated without splitting a character", async () => {
  stubFetch(async () => new Response("Eggs!", { status: 206 }));
  expect(await loadTextPreview(CLIP_URL, 4)).toEqual({
    text: "Eggs",
    truncated: true,
  });

  // "č" takes two bytes, so a two-byte limit cuts it in half.
  stubFetch(async () => new Response("ač!", { status: 206 }));
  expect(await loadTextPreview(CLIP_URL, 2)).toEqual({
    text: "a",
    truncated: true,
  });
});

test("still works when the server sends the whole file", async () => {
  stubFetch(async () => new Response("Eggs and milk", { status: 200 }));
  expect(await loadTextPreview(CLIP_URL, 4)).toEqual({
    text: "Eggs",
    truncated: true,
  });
});

test("gives nothing when the file can't be read", async () => {
  for (const respond of [
    async () => new Response("Forbidden", { status: 403 }),
    async () => {
      throw new TypeError("Failed to fetch");
    },
  ]) {
    stubFetch(respond);
    expect(await loadTextPreview(CLIP_URL, 64)).toBeNull();
  }
});
