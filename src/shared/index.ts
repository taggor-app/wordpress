/**
 * The rules every Taggor platform integration shares: the tag and attribute name rules, the
 * attribute lines, the placement check, the message for a text that is not a site key, the loader
 * address and snippet, HTML escaping and the text helpers. The DOM builder is its own module, `dom.ts`, so this one stays free of the DOM
 * types.
 */
export {
  formatAttributeLines,
  parseAttributeLines,
  type Attribute,
  type AttributeProblem,
  type AttributeProblemCode,
  type ParsedAttributes,
} from "./attribute-lines.js";
export { escapeHtml } from "./html.js";
export {
  DEFAULT_LOADER_ORIGIN,
  isLoaderOrigin,
  loaderSnippet,
  loaderUrl,
  readLoaderSnippet,
  type LoaderSnippetParts,
} from "./loader.js";
export {
  PREVIEW_HINT_DELAY_MS,
  PREVIEW_NOTE_MESSAGES,
  type PreviewNoteKey,
} from "./preview-note.js";
export { checkPlacement, type PlacementCheck, type PlacementRefusal } from "./placement.js";
export { INVALID_SITE_KEY_TEXT } from "./site-key.js";
export { isAttributeName, isComponentTag } from "./tag-rules.js";
export { localeOf, translator, type Catalogs, type Locale, type Translate } from "./texts.js";
