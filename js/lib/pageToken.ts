// Forms carry a token that expires (CSRF_TOKEN_LIFETIME in anti-csrf.php). The
// server tells the page how many seconds it had left when the page loaded.
const REQUEST_MARGIN_MS = 10_000;

export const pageTokenExpired = (
  expiresInSeconds: number,
  loadedAt: number,
  now = Date.now(),
) => now >= loadedAt + expiresInSeconds * 1000 - REQUEST_MARGIN_MS;

/**
 * The home page with a link already in the box and a fresh token. The link is
 * in the fragment, which the browser never sends to the server.
 */
export const createCodeHref = (root: string, url: string) => {
  const home = new URL(`${root}/`, location.origin);
  home.hash = new URLSearchParams({ link: url }).toString();
  return home.href;
};

/** The link createCodeHref() put in a fragment such as location.hash. */
export const linkFromFragment = (hash: string) =>
  new URLSearchParams(hash.replace(/^#/, "")).get("link") || null;
