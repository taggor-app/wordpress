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
