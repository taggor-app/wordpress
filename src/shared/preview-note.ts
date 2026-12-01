/**
 * What an integration says when its component does not show in the platform's editor or preview,
 * where the site's own snippet does not run and the component loads the loader itself. The
 * loader mounts nothing on a hostname outside the allowed domains of the key's environment and
 * says nothing to the page, so after `PREVIEW_HINT_DELAY_MS` without the component defined the
 * integration shows a note with the page's exact hostname and where to allow it. The note shows
 * no command: the one that sets domains replaces the whole list, and a copied line would drop the
 * live site's domains.
 */
import type { Catalogs } from "./texts.js";

/**
 * How long the editor waits for the component to be defined before it adds the note. A loader
 * that may mount answers in about a second; the wait covers a slow connection.
 */
export const PREVIEW_HINT_DELAY_MS = 8000;

/** The key of a text of the note. */
export type PreviewNoteKey = "previewNotShown" | "previewAttach";

/** The note's texts: what happened and where to allow the address (the hostname goes between). */
export const PREVIEW_NOTE_MESSAGES: Catalogs<PreviewNoteKey> = {
  en: {
    previewNotShown:
      "It did not show here. Add this address to the allowed domains of this environment of the site, in the Taggor portal (the site's screen, domains) or with your agent:",
    previewAttach: "If the address is already allowed, attach the component to the site.",
  },
  "pt-BR": {
    previewNotShown:
      "Ele não apareceu aqui. Inclua este endereço nos domínios permitidos deste ambiente do site, no portal do Taggor (a tela do site, em domínios) ou com o seu agente:",
    previewAttach: "Se o endereço já está permitido, anexe o componente ao site.",
  },
};
