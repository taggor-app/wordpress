/**
 * The one address and the one script tag that load a site's Taggor loader, for the integrations
 * that write the snippet themselves. The text is byte for byte what the Taggor API returns
 * for `GET /v1/sites/{id}/snippet`:
 * `<script async src="<loader origin>/s/<site key>.js"></script>`.
 *
 * Nothing reaches the text but an origin and a site key that each match a strict
 * pattern (lowercase letters, digits, dots, dashes, an optional port; `st_` and ten characters),
 * so the snippet holds no character HTML treats specially and needs no escaping. Anything else
 * throws before a text exists.
 */
import { isSiteKey } from "@taggor/contract/zod-free";

/**
 * Where the loader is served in production; the same value as `Loader::DEFAULT_ORIGIN` of the
 * WordPress plugin.
 */
export const DEFAULT_LOADER_ORIGIN = "https://cdn.taggorcdn.com";

/**
 * A bare origin: `https` and a lowercase host with an optional port, or `http` on a loopback host
 * (local development and tests). No path, query, credentials or uppercase, so the text reads the
 * same in a URL and in an attribute. Checked by pattern, not by `URL`, which would normalize.
 */
const LOADER_ORIGIN =
  /^(?:https:\/\/[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?|http:\/\/(?:localhost|127\.0\.0\.1|\[::1\]))(?::[0-9]{1,5})?$/;

/**
 * Whether a text is an origin a loader may be served from.
 * Inputs: any value. Output: a type guard. Errors: none. Side effects: none.
 */
export function isLoaderOrigin(value: unknown): value is string {
  return typeof value === "string" && LOADER_ORIGIN.test(value);
}

/**
 * The address of a site's loader; the single place that joins the origin and the key.
 *
 * Inputs: a loader origin and a site key (of the environment the page belongs to).
 * Output: `<origin>/s/<site key>.js`. Errors: `RangeError` when the key is not a site key or the
 * origin is not a bare origin. Side effects: none.
 */
export function loaderUrl(origin: string, siteKey: string): string {
  if (!isSiteKey(siteKey)) throw new RangeError("not a site key");
  if (!isLoaderOrigin(origin)) throw new RangeError("not a bare https origin");
  return `${origin}/s/${siteKey}.js`;
}

/**
 * The install snippet of a site, as HTML: one `async` classic script.
 *
 * Inputs and errors: as `loaderUrl`. Output: `<script async src="…"></script>`, no line break.
 * Where it may go: at the end of `<body>`, or loaded so that it never runs before the parser
 * reaches an import map of the page. Side effects: none.
 */
export function loaderSnippet(origin: string, siteKey: string): string {
  return `<script async src="${loaderUrl(origin, siteKey)}"></script>`;
}

/** What `readLoaderSnippet` found in a text. */
export interface LoaderSnippetParts {
  readonly origin: string;
  readonly siteKey: string;
}

const SNIPPET = /^<script async src="([^"]*)\/s\/([^"/]*)\.js"><\/script>$/;

/**
 * Reads back a text written by `loaderSnippet`.
 *
 * Inputs: any text (what a platform stored for the integration). Output: the origin and the site
 * key when the text is exactly a snippet `loaderSnippet` writes, else `null` (an edited or foreign
 * text is never guessed at). Errors: none. Side effects: none.
 */
export function readLoaderSnippet(html: string): LoaderSnippetParts | null {
  const match = SNIPPET.exec(html);
  const origin = match?.[1];
  const siteKey = match?.[2];
  if (origin === undefined || siteKey === undefined) return null;
  return isLoaderOrigin(origin) && isSiteKey(siteKey) ? { origin, siteKey } : null;
}
