/**
 * The sentence the props form shows when a value is refused, one per problem of the
 * component contract's value check.
 */
import type { ValueProblem } from "@taggor/contract/zod-free";

import { __ } from "./wordpress.ts";

/**
 * The translated sentence of a problem.
 * Inputs: the problem `applyFieldInput` returned. Output: the text. Errors: none. Side effects: none.
 */
export function problemText(problem: ValueProblem): string {
  switch (problem) {
    case "too-long":
      return __("This value is too long for the prop.", "taggor");
    case "too-short":
      return __("This value is too short for the prop.", "taggor");
    case "below-min":
      return __("This value is below the minimum the prop accepts.", "taggor");
    case "above-max":
      return __("This value is above the maximum the prop accepts.", "taggor");
    case "not-integer":
      return __("This prop takes a whole number.", "taggor");
    case "not-allowed":
      return __("This value is not one the prop accepts.", "taggor");
    case "too-deep":
    case "too-large":
    case "missing-field":
      return __("This JSON does not have the shape the prop declares.", "taggor");
    case "wrong-type":
    case "malformed":
      return __("This is not a valid value for the prop.", "taggor");
  }
}
