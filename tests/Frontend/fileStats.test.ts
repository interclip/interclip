import { afterEach, expect, test, vi } from "vitest";
import { describeFileStats, loadFileStats } from "../../js/lib/fileStats";

afterEach(() => vi.unstubAllGlobals());

const HOUR = 60 * 60 * 1000;
const NOW = 1_800_000_000_000;

function fakeStorage(initial: Record<string, string> = {}) {
  const items = new Map(Object.entries(initial));
  return {
    getItem: (key: string) => items.get(key) ?? null,
    setItem: (key: string, value: string) => void items.set(key, value),
    items,
  };
}

// Each test answers fetch with one stubbed response.
const stubFetch = (implementation: () => Promise<Response>) => {
  const fetch = vi.fn(implementation);
  vi.stubGlobal("fetch", fetch);
  return fetch;
};

const respond = (status: number, body: unknown) =>
  stubFetch(async () => new Response(JSON.stringify(body), { status }));

test("fetches stats and caches them for an hour", async () => {
  const storage = fakeStorage();
  const fetch = respond(200, { bytes: 2048, count: 2 });
  expect(await loadFileStats(storage, NOW)).toEqual({
    bytes: 2048,
    count: 2,
  });
  expect(fetch).toHaveBeenCalledWith("/api/admin/file-stats", {
    credentials: "same-origin",
  });
  expect(JSON.parse(storage.items.get("file_stat")!)).toEqual({
    value: { bytes: 2048, count: 2 },
    expires: NOW + HOUR,
  });
});

test("uses the cache until it expires", async () => {
  const cached = JSON.stringify({
    value: { bytes: 1, count: 1 },
    expires: NOW + 1,
  });
  const fetch = respond(200, { bytes: 9, count: 9 });
  expect(await loadFileStats(fakeStorage({ file_stat: cached }), NOW)).toEqual({
    bytes: 1,
    count: 1,
  });
  expect(fetch).not.toHaveBeenCalled();

  expect(
    await loadFileStats(fakeStorage({ file_stat: cached }), NOW + 1),
  ).toEqual({ bytes: 9, count: 9 });
});

test("ignores caches from older versions and broken caches", async () => {
  for (const file_stat of [
    // The old cache kept the expiry as a string.
    JSON.stringify({
      value: { bytes: 1, count: 1 },
      expires: String(NOW + HOUR),
    }),
    "{not json",
    JSON.stringify({ value: { bytes: "1" }, expires: NOW + HOUR }),
  ]) {
    respond(200, { bytes: 5, count: 1 });
    expect(await loadFileStats(fakeStorage({ file_stat }), NOW)).toEqual({
      bytes: 5,
      count: 1,
    });
  }
});

test("returns nothing and caches nothing when the API fails", async () => {
  for (const stub of [
    () =>
      respond(503, { status: "error", result: "file statistics unavailable" }),
    () => respond(200, { status: "error" }),
    () =>
      stubFetch(async () => {
        throw new TypeError("Failed to fetch");
      }),
  ]) {
    stub();
    const storage = fakeStorage();
    expect(await loadFileStats(storage, NOW)).toBeNull();
    expect(storage.items.size).toBe(0);
  }
});

test("describes stats for the dashboard", () => {
  expect(describeFileStats({ bytes: 3 * 1024 ** 2, count: 2 })).toEqual({
    files: "2",
    size: "3 MB",
    average: "Average file size: 1.5 MB",
  });
  expect(describeFileStats({ bytes: 0, count: 0 })).toEqual({
    files: "0",
    size: "0 Bytes",
    average: "",
  });
  expect(describeFileStats(null)).toEqual({
    files: "Unavailable",
    size: "Unavailable",
    average: "",
  });
});
