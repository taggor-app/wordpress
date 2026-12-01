/**
 * Drops the comment lines esbuild writes above each bundled module to name its source file
 * (`// src/editor/catalog.ts`). Those names depend on the folder the build runs in, so without
 * them an integration's bundle is the same bytes whichever checkout builds it, and it carries
 * no file layout to the people who install it. Its own module, for the build scripts only.
 */

/** One such line: optional indentation, `// `, then a relative path ending in a source extension. */
const SOURCE_PATH_LINE =
  /^[ \t]*\/\/ (?:\.\.?\/)*[\w@.+-]+(?:\/[\w@.+-]+)*\.(?:[cm]?[jt]sx?|css)\r?\n/gm;

/**
 * Removes esbuild's source-path comment lines from a bundle.
 * Inputs: the bundle's text. Output: the same text without those lines; every other line, a
 * comment that says anything else included, stays. Errors: none. Side effects: none.
 */
export function withoutSourcePaths(code: string): string {
  return code.replace(SOURCE_PATH_LINE, "");
}
