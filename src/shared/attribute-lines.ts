/**
 * The attributes of a component placed on a page by a platform integration, as text a person
 * edits: one attribute per line, `name=value`, a name alone for a boolean attribute. Plain lines
 * on purpose: the text travels as one string setting, which every platform's API carries (a
 * Framer property control, a Wix widget property).
 *
 * Names follow `isAttributeName` (lowercase, never `on…`, `style` or `is`), minus the names the
 * caller reserves (React reads `children`, `key` and `ref` from an element's props). Values are
 * text and stay text: an integration writes them only as attribute values, never as HTML.
 */
import { isAttributeName } from "./tag-rules.js";

/** One attribute to write on the component's tag. */
export interface Attribute {
  readonly name: string;
  readonly value: string;
}

/** Why a line gives no attribute. */
export type AttributeProblemCode = "invalid_name" | "reserved_name" | "duplicate_name";

/** A line that gives no attribute. */
export interface AttributeProblem {
  /** The line, from 1. */
  readonly line: number;
  readonly code: AttributeProblemCode;
  /** The name as written on the line. */
  readonly name: string;
}

/** What `parseAttributeLines` reads. */
export interface ParsedAttributes {
  /** The attributes of the valid lines, in order. */
  readonly attributes: readonly Attribute[];
  /** One entry per refused line; empty when every line is valid. */
  readonly problems: readonly AttributeProblem[];
}

/**
 * Reads the attribute lines.
 *
 * Inputs: the text (any text: a person edits it) and the valid names the platform cannot write
 * as attributes (none by default). Output: the attributes of the valid lines and a problem for
 * each other line; blank lines are skipped, the name and the value lose the spaces around them,
 * the first `=` ends the name and a second line for the same name is refused.
 * Errors: none. Side effects: none.
 */
export function parseAttributeLines(
  text: string,
  reservedNames: readonly string[] = [],
): ParsedAttributes {
  const attributes: Attribute[] = [];
  const problems: AttributeProblem[] = [];
  const seen = new Set<string>();
  text.split(/\r\n|\r|\n/).forEach((raw, index) => {
    if (raw.trim() === "") return;
    const cut = raw.indexOf("=");
    const name = (cut === -1 ? raw : raw.slice(0, cut)).trim();
    const value = cut === -1 ? "" : raw.slice(cut + 1).trim();
    const code = problemOf(name, seen, reservedNames);
    if (code !== null) {
      problems.push({ line: index + 1, code, name });
      return;
    }
    seen.add(name);
    attributes.push({ name, value });
  });
  return { attributes, problems };
}

function problemOf(
  name: string,
  seen: ReadonlySet<string>,
  reservedNames: readonly string[],
): AttributeProblemCode | null {
  if (!isAttributeName(name)) return "invalid_name";
  if (reservedNames.includes(name)) return "reserved_name";
  return seen.has(name) ? "duplicate_name" : null;
}

/**
 * Writes attributes as lines, the form `parseAttributeLines` reads.
 * Inputs: attributes whose names are valid. Output: one line each, `name` alone for an empty
 * value. Errors: none. Side effects: none.
 */
export function formatAttributeLines(attributes: readonly Attribute[]): string {
  return attributes.map(({ name, value }) => (value === "" ? name : `${name}=${value}`)).join("\n");
}
