export type DragKind = "file" | "link";

/**
 * What a drag carries, as far as this page can take it. Files come first: a
 * file dragged from some apps also lists a URL.
 */
export function dragKind(
  types: readonly string[],
  accepts: { files: boolean; links: boolean },
): DragKind | null {
  if (types.includes("Files")) return accepts.files ? "file" : null;
  if (types.includes("text/uri-list")) return accepts.links ? "link" : null;
  return null;
}

/**
 * The first link in a dropped URI list; lines starting with # are comments
 * (https://www.rfc-editor.org/rfc/rfc2483.html#section-5).
 */
export function droppedLink(getData: (type: string) => string): string | null {
  const link = getData("text/uri-list")
    .split(/\r?\n/)
    .map((line) => line.trim())
    .find((line) => line !== "" && !line.startsWith("#"));
  return link ?? null;
}
