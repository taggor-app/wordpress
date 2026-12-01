/**
 * The live preview of the Taggor block inside the editor: the component's real tag in
 * the editor's canvas, and the site's loader in the canvas document so the tag becomes the
 * component.
 *
 * Plain DOM calls on the document the block lives in (the editor's iframe), with no HTML parsing:
 * the tag is created by name and each attribute is set by `setAttribute`, which is how a page's
 * HTML reaches the component too. React is kept out of the tag on purpose: React 19 assigns
 * properties on a defined custom element, and the block stores attribute text.
 */
import type { SavedAttributes } from "./prop-fields.ts";
import { isAttributeName, isComponentTag } from "../shared/index.ts";

/** Marks the loader script this module added, so a document gets it once. */
const LOADER_MARK = "data-taggor-block-loader";

/**
 * Adds the site's loader to a document, once.
 *
 * Inputs: the document of the editor canvas and the loader's address (null when no site is
 * chosen: nothing is added). Output: none. A classic script: created by a script, it runs after
 * the canvas document was parsed, and the loader watches the document for tags added later, so
 * one script serves every block of the post. Errors: none. Side effects: at most one `<script>`
 * appended to the document's `<head>`.
 */
export function ensureLoader(document: Document, loaderUrl: string | null): void {
  if (loaderUrl === null || document.querySelector(`script[${LOADER_MARK}]`) !== null) return;
  const script = document.createElement("script");
  script.async = true;
  script.src = loaderUrl;
  script.setAttribute(LOADER_MARK, "");
  document.head.append(script);
}

/**
 * Puts the component's tag, with the saved attributes, as the only child of a container.
 *
 * Inputs: the container (an element of the editor canvas), the component's tag and the block's
 * saved attributes. Output: none. A tag that is not a component tag empties the container, and a
 * name that is not an attribute name is skipped. The
 * element is always created anew: a component reads most attributes when it mounts, and a fresh
 * element shows exactly what a visitor's page will. Errors: none. Side effects: replaces the
 * container's children.
 */
export function mountPreview(container: Element, tag: string, attributes: SavedAttributes): void {
  if (!isComponentTag(tag)) {
    container.replaceChildren();
    return;
  }
  const element = container.ownerDocument.createElement(tag);
  for (const [name, value] of Object.entries(attributes)) {
    // The server render leaves the same names out: an `onclick` saved in a post by hand never
    // becomes a handler, here or on the page.
    if (isAttributeName(name)) element.setAttribute(name, value === true ? "" : value);
  }
  container.replaceChildren(element);
}
