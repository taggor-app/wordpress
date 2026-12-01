/**
 * The configuration the plugin hands the block's editor script: the object
 * `Block::configure_editor` writes to `window.taggorBlockEditor` before the script runs. Public
 * facts only; the API key is never in it.
 */

/** What the editor script knows about the plugin's settings. */
export interface EditorConfig {
  /** The address of the chosen site's loader, or null when no site is chosen. */
  readonly loaderUrl: string | null;
  /** The address of the plugin's settings screen, or null for a user who cannot open it. */
  readonly settingsUrl: string | null;
}

function httpUrl(value: unknown): string | null {
  return typeof value === "string" && /^https?:\/\//.test(value) ? value : null;
}

/**
 * Reads the configuration.
 *
 * Inputs: the value of `window.taggorBlockEditor` (anything: another script could have replaced
 * it). Output: the two addresses, each null unless it is an `http(s)` URL. Errors: none. Side
 * effects: none.
 */
export function readEditorConfig(raw: unknown): EditorConfig {
  const config = typeof raw === "object" && raw !== null ? (raw as Record<string, unknown>) : {};
  return { loaderUrl: httpUrl(config["loaderUrl"]), settingsUrl: httpUrl(config["settingsUrl"]) };
}
