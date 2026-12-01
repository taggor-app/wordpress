/**
 * Which tag and which attribute names a platform integration writes on a page: the same rules
 * as `Tag_Renderer` in the WordPress plugin, so no Taggor integration ever writes a tag or an
 * attribute another one refuses.
 */

/** Longest tag: the component contract's limit for `tag`. */
const TAG_MAX_LENGTH = 64;

/** Longest attribute name: the kebab-case form of the contract's longest prop name. */
const ATTRIBUTE_NAME_MAX_LENGTH = 80;

/** Names with a hyphen that HTML reserves for SVG and MathML. */
const RESERVED_TAGS: readonly string[] = [
  "annotation-xml",
  "color-profile",
  "font-face",
  "font-face-src",
  "font-face-uri",
  "font-face-format",
  "font-face-name",
  "missing-glyph",
];

/** Attributes never written, besides the event handlers refused by prefix. */
const DENIED_ATTRIBUTES: readonly string[] = ["style", "is"];

/**
 * Whether a text is a tag a Taggor component can have: lowercase ASCII letters and digits,
 * starting with a letter, with at least one hyphen, and not a name HTML reserves.
 * Inputs: any value. Output: a boolean. Errors: none. Side effects: none.
 */
export function isComponentTag(tag: unknown): tag is string {
  return (
    typeof tag === "string" &&
    tag.length <= TAG_MAX_LENGTH &&
    /^[a-z][a-z0-9]*(?:-[a-z0-9]+)+$/.test(tag) &&
    !RESERVED_TAGS.includes(tag)
  );
}

/**
 * Whether a text may be written as an attribute name of a component: lowercase letters, digits
 * and hyphens, starting with a letter, never `style`, `is` or a name starting with `on` (an
 * inline event handler on any element).
 * Inputs: any value. Output: a boolean. Errors: none. Side effects: none.
 */
export function isAttributeName(name: unknown): name is string {
  return (
    typeof name === "string" &&
    name.length <= ATTRIBUTE_NAME_MAX_LENGTH &&
    /^[a-z][a-z0-9-]*$/.test(name) &&
    !name.startsWith("on") &&
    !DENIED_ATTRIBUTES.includes(name)
  );
}
