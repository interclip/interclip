export interface TextPreview {
  text: string;
  truncated: boolean;
}

/**
 * The start of a text clip, read straight from its public URL, or null when
 * it can't be read. One byte past the limit says whether there is more.
 */
export async function loadTextPreview(
  url: string,
  limit: number,
): Promise<TextPreview | null> {
  try {
    const response = await fetch(url, {
      headers: { Range: `bytes=0-${limit}` },
    });
    if (!response.ok) return null;
    const bytes = new Uint8Array(await response.arrayBuffer());
    // Streaming leaves out a character the cut split in two.
    const text = new TextDecoder().decode(bytes.subarray(0, limit), {
      stream: true,
    });
    return { text, truncated: bytes.length > limit };
  } catch {
    return null;
  }
}
