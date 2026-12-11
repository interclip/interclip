/**
 * The clip code in pasted text: spaces are dropped, and a full link such as
 * interclip.app/x7Kq2 gives its last path part. Mirrors clipCodeFromInput()
 * in includes/lib/functions.php, which does the same without JavaScript.
 */
export function clipCodeFromInput(input: string): string {
  const compact = input.replace(/\s+/g, "");
  if (!compact.includes("/")) return compact;
  const path = compact.replace(/[?#].*$/s, "").replace(/\/+$/, "");
  return path.slice(path.lastIndexOf("/") + 1);
}
