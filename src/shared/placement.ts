/**
 * The check every platform integration runs before it places a component: the typed tag, trimmed, must be a component tag (`isComponentTag`)
 * and every attribute line must give an attribute (`parseAttributeLines`).
 */
import { parseAttributeLines, type Attribute, type AttributeProblem } from "./attribute-lines.js";
import { isComponentTag } from "./tag-rules.js";

/** Why a placement is refused: the tag, or the attribute lines (every refused line listed). */
export type PlacementRefusal =
  | { readonly ok: false; readonly reason: "invalid_tag" }
  | {
      readonly ok: false;
      readonly reason: "invalid_attributes";
      readonly problems: readonly AttributeProblem[];
    };

/** What `checkPlacement` found. */
export type PlacementCheck =
  /** The trimmed tag and the attributes of the lines, in order. */
  | { readonly ok: true; readonly tag: string; readonly attributes: readonly Attribute[] }
  | PlacementRefusal;

/**
 * Checks what a person typed before a component is placed.
 *
 * Inputs: the typed tag, the typed attribute lines and the valid names the platform cannot write
 * as attributes (none by default; see `parseAttributeLines`). Output: the trimmed tag and the
 * attributes, or why not: `invalid_tag` when the trimmed tag is not a component tag (the lines are
 * then not read), `invalid_attributes` with every problem when at least one line is refused.
 * Errors: none. Side effects: none.
 */
export function checkPlacement(
  tag: string,
  lines: string,
  reservedNames: readonly string[] = [],
): PlacementCheck {
  const trimmed = tag.trim();
  if (!isComponentTag(trimmed)) return { ok: false, reason: "invalid_tag" };
  const { attributes, problems } = parseAttributeLines(lines, reservedNames);
  if (problems.length > 0) return { ok: false, reason: "invalid_attributes", problems };
  return { ok: true, tag: trimmed, attributes };
}
