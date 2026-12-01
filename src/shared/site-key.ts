/**
 * What every integration says when a typed text is not a site key, in the languages of
 * `texts.ts`. One text for all of them, next to the rule it describes: a site key is `st_`
 * followed by 10 characters, each a lowercase letter or a digit from 2 to 7 (`isSiteKey` of the
 * component contract, the check every integration runs before using a key).
 */
import type { Locale } from "./texts.js";

/** The message for a text that is not a site key, by language. Plain text, no placeholder. */
export const INVALID_SITE_KEY_TEXT: Readonly<Record<Locale, string>> = Object.freeze({
  en: "That is not a site key. A site key is st_ followed by 10 characters, each a lowercase letter or a digit from 2 to 7.",
  "pt-BR":
    "Isso não é uma site key. Uma site key é st_ seguido de 10 caracteres, cada um uma letra minúscula ou um dígito de 2 a 7.",
});
