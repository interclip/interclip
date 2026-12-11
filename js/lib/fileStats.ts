import { int, minimum, object } from "zod/mini";
import type { infer as Infer } from "zod/mini";
import { formatBytes } from "./utils";

const CACHE_KEY = "file_stat";
const CACHE_TTL_MS = 60 * 60 * 1000;

const fileStatsSchema = object({
  bytes: int().check(minimum(0)),
  count: int().check(minimum(0)),
});
const cacheSchema = object({ value: fileStatsSchema, expires: int() });

export type FileStats = Infer<typeof fileStatsSchema>;

type Fetcher = (url: string, init: RequestInit) => Promise<Response>;
type Storage = Pick<globalThis.Storage, "getItem" | "setItem">;

const readCache = (storage: Storage, now: number): FileStats | null => {
  try {
    const cache = cacheSchema.safeParse(
      JSON.parse(storage.getItem(CACHE_KEY) ?? "null"),
    );
    return cache.success && now < cache.data.expires ? cache.data.value : null;
  } catch {
    return null;
  }
};

/** File totals for the admin dashboard, cached for an hour. Null if unavailable. */
export async function loadFileStats(
  fetcher: Fetcher,
  storage: Storage,
  now = Date.now(),
  root = "",
): Promise<FileStats | null> {
  const cached = readCache(storage, now);
  if (cached) return cached;

  try {
    const response = await fetcher(`${root}/api/admin/file-stats`, {
      credentials: "same-origin",
    });
    if (!response.ok) return null;
    const stats = fileStatsSchema.safeParse(await response.json());
    if (!stats.success) return null;
    storage.setItem(
      CACHE_KEY,
      JSON.stringify({ value: stats.data, expires: now + CACHE_TTL_MS }),
    );
    return stats.data;
  } catch {
    return null;
  }
}

export function describeFileStats(stats: FileStats | null) {
  if (!stats) return { files: "Unavailable", size: "Unavailable", average: "" };
  return {
    files: `${stats.count}`,
    size: formatBytes(stats.bytes),
    average:
      stats.count > 0
        ? `Average file size: ${formatBytes(stats.bytes / stats.count)}`
        : "",
  };
}
