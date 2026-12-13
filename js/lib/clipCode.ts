/** Text as a URL, with https:// assumed when it names no scheme. */
const asUrl = (compact: string) => {
  const hasScheme = /^[a-z][a-z\d+.-]*:\/\//i.test(compact);
  try {
    return new URL(hasScheme ? compact : `https://${compact}`);
  } catch {
    return null;
  }
};

/**
 * The clip code in pasted text: spaces are dropped, and a link to this site
 * such as interclip.app/x7Kq2 gives its last path part. Links elsewhere are
 * left as they are, for validation to reject. Mirrors clipCodeFromInput() in
 * includes/lib/functions.php, which does the same without JavaScript.
 */
export function clipCodeFromInput(input: string): string {
  const compact = input.replace(/\s+/g, "");
  if (!compact.includes("/")) return compact;
  const url = asUrl(compact);
  if (!url || url.host !== location.host) return compact;
  const path = url.pathname.replace(/\/+$/, "");
  return path.slice(path.lastIndexOf("/") + 1);
}

/** Pasted text, spaces dropped, when it is a link to some other site. */
export function foreignLink(input: string): string | null {
  const compact = input.replace(/\s+/g, "");
  if (!compact.includes("/")) return null;
  const url = asUrl(compact);
  return url && url.host !== location.host ? compact : null;
}
