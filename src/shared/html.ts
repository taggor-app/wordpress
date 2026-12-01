/**
 * HTML escaping for the text the platform integrations write. The five characters that can end
 * a text node or a quoted attribute value become entities, so a value is only ever text.
 */

/**
 * Escapes a text for HTML: `&`, `<`, `>`, `"` and `'` become entities, so the result is safe as
 * the content of an element and inside a single- or double-quoted attribute value.
 * Not for a `<script>` or `<style>` body, where entities are not decoded.
 * Inputs: any text. Output: the escaped text. Errors: none. Side effects: none.
 */
export function escapeHtml(text: string): string {
  return text
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}
