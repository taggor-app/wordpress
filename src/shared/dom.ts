/// <reference lib="dom" />
/**
 * A small DOM builder for the screens of the platform integrations (a plugin window, a dashboard
 * page, a settings panel). Elements are created by name and every text goes in as a text node:
 * nothing in an integration parses HTML.
 */

/** What `element` sets on a new element. */
export interface ElementOptions {
  /** Attributes by name. */
  readonly attributes?: Readonly<Record<string, string>>;
  /** The element's text, as a text node. */
  readonly text?: string;
  readonly children?: readonly Node[];
}

/**
 * Creates an element.
 * Inputs: the document, a tag name and what to set. Output: the element, not attached.
 * Errors: none. Side effects: none.
 */
export function element<K extends keyof HTMLElementTagNameMap>(
  document: Document,
  tag: K,
  options: ElementOptions = {},
): HTMLElementTagNameMap[K] {
  const node = document.createElement(tag);
  for (const [name, value] of Object.entries(options.attributes ?? {})) {
    node.setAttribute(name, value);
  }
  if (options.text !== undefined) node.textContent = options.text;
  node.append(...(options.children ?? []));
  return node;
}

/**
 * Adds a site's Taggor loader to a page at most once, for the surfaces where the platform's own
 * snippet does not run (an editor canvas, a preview).
 *
 * The script is built with `createElement` and its address set as a property, never parsed as
 * HTML; the address is `loaderUrl`'s, which only joins a checked origin and a checked site key.
 * A page that already holds a script with that address (a second component, or the snippet
 * itself) gets nothing: the loader is not downloaded twice.
 *
 * Inputs: the page's document and the loader's address. Output: `true` when a script was added
 * (`<script async src="url">` at the end of `<body>`), `false` when one was there. Errors:
 * whatever the page throws on the write (a Trusted Types policy of the page, for one); the caller
 * decides. Side effects: at most one element added.
 */
export function ensureLoaderScript(document: Document, url: string): boolean {
  for (const script of Array.from(document.scripts)) {
    if (script.getAttribute("src") === url) return false;
  }
  const script = document.createElement("script");
  script.async = true;
  script.src = url;
  document.body.append(script);
  return true;
}
