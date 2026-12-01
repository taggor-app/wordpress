/**
 * How a platform integration picks its language and fills a text: Taggor's integrations show
 * their texts in English and Brazilian Portuguese, from one catalog module each.
 */

/** The languages of an integration's texts. */
export type Locale = "en" | "pt-BR";

/** The texts of one integration: the same keys in every language. */
export type Catalogs<Key extends string> = Readonly<Record<Locale, Readonly<Record<Key, string>>>>;

/** Gives the text of a key, with `{name}` placeholders replaced by plain text values. */
export type Translate<Key extends string> = (
  key: Key,
  values?: Readonly<Record<string, string>>,
) => string;

/**
 * The locale for a browser language.
 * Inputs: a language tag (`navigator.language`, a page's `lang`). Output: `pt-BR` for any
 * Portuguese, else `en`. Errors: none. Side effects: none.
 */
export function localeOf(language: string): Locale {
  return /^pt\b/i.test(language) ? "pt-BR" : "en";
}

/**
 * The translator of a locale over an integration's catalogs.
 * Inputs: the catalogs and the locale. Output: the function; a placeholder without a value stays
 * as written. The result is plain text: callers set it as text, never as HTML. Errors: none.
 * Side effects: none.
 */
export function translator<Key extends string>(
  catalogs: Catalogs<Key>,
  locale: Locale,
): Translate<Key> {
  const catalog = catalogs[locale];
  return (key, values = {}) =>
    catalog[key].replace(/\{(\w+)\}/g, (placeholder, name: string) => values[name] ?? placeholder);
}
