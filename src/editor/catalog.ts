/**
 * What the Taggor block reads from the plugin's REST routes: the components attached
 * to the chosen site and what one component declares. The answers are untrusted JSON, read field
 * by field; the request function is injected, so this module has no WordPress import and the
 * tests give it plain data.
 */
import { isComponentTag } from "../shared/index.ts";

/** One component attached to the site, as the block's picker lists it. */
export interface CatalogComponent {
  readonly id: string;
  readonly tag: string;
  /** Off for this site in Taggor (the kill switch of the attachment). */
  readonly enabled: boolean;
  readonly archived: boolean;
  /** Whether the site's environment has a version of it to serve. */
  readonly served: boolean;
}

/** The chosen site and its components. */
export interface Catalog {
  readonly siteName: string;
  /** `production` or `staging`; an empty string when the route did not say. */
  readonly environment: string;
  readonly components: readonly CatalogComponent[];
}

/** What the served version of a component declares. */
export interface ComponentDefinition {
  readonly id: string;
  readonly tag: string;
  readonly title: string;
  readonly description: string;
  /** The manifest's `props`, still untrusted: `propFields` reads it. */
  readonly props: unknown;
}

/** A failed read: the route's error code and its translated message. */
export interface CatalogFailure {
  readonly code: string;
  readonly message: string;
}

/** The outcome of a read. */
export type CatalogResult<T> =
  | { readonly ok: true; readonly value: T }
  | { readonly ok: false; readonly failure: CatalogFailure };

/** WordPress's `apiFetch`, as far as this module needs it: a path in, the decoded JSON out. */
export type Fetch = (options: { path: string }) => Promise<unknown>;

const COMPONENT_ID_PATTERN = /^cmp_[0-9a-hjkmnp-tv-z]{26}$/;

/** The routes of `Rest_Controller` in the plugin. */
const COMPONENTS_PATH = "/taggor/v1/components";

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

function text(value: unknown): string {
  return typeof value === "string" ? value : "";
}

/**
 * The failure of a rejected request. `api-fetch` rejects with the route's JSON error
 * (`{ code, message }`); anything else (the network, a page of HTML) reads as `unknown`.
 */
function failureOf(reason: unknown): CatalogFailure {
  return isRecord(reason) && typeof reason["code"] === "string"
    ? { code: reason["code"], message: text(reason["message"]) }
    : { code: "unknown", message: "" };
}

function componentOf(row: unknown): CatalogComponent | undefined {
  if (!isRecord(row)) return undefined;
  const id = text(row["id"]);
  const tag = text(row["tag"]);
  if (!COMPONENT_ID_PATTERN.test(id) || !isComponentTag(tag)) return undefined;
  return {
    id,
    tag,
    enabled: row["enabled"] === true,
    archived: row["archived"] === true,
    served: row["served"] === true,
  };
}

/**
 * Reads the chosen site and its attached components.
 *
 * Inputs: the request function. Output: `{ ok: true, value }` with the rows that have a component
 * id and a component tag (anything else is dropped), sorted by tag; or `{ ok: false, failure }`
 * when the route answered an error or the request failed. Errors: never rejects. Side effects:
 * one request.
 */
export async function readCatalog(fetch: Fetch): Promise<CatalogResult<Catalog>> {
  let body: unknown;
  try {
    body = await fetch({ path: COMPONENTS_PATH });
  } catch (reason) {
    return { ok: false, failure: failureOf(reason) };
  }
  const site = isRecord(body) && isRecord(body["site"]) ? body["site"] : {};
  const rows = isRecord(body) && Array.isArray(body["components"]) ? body["components"] : [];
  return {
    ok: true,
    value: {
      siteName: text(site["name"]),
      environment: text(site["environment"]),
      components: rows
        .map(componentOf)
        .filter((component) => component !== undefined)
        .sort((a, b) => a.tag.localeCompare(b.tag)),
    },
  };
}

/**
 * Reads what one component declares.
 *
 * Inputs: the request function and the component's id (anything that is not a component id fails
 * without a request, with code `unknown`). Output: the definition, or the failure. Errors: never
 * rejects. Side effects: at most one request.
 */
export async function readDefinition(
  fetch: Fetch,
  componentId: string,
): Promise<CatalogResult<ComponentDefinition>> {
  if (!COMPONENT_ID_PATTERN.test(componentId)) {
    return { ok: false, failure: { code: "unknown", message: "" } };
  }
  let body: unknown;
  try {
    body = await fetch({ path: `${COMPONENTS_PATH}/${componentId}` });
  } catch (reason) {
    return { ok: false, failure: failureOf(reason) };
  }
  const row = isRecord(body) ? body : {};
  return {
    ok: true,
    value: {
      id: componentId,
      tag: text(row["tag"]),
      title: text(row["title"]),
      description: text(row["description"]),
      props: row["props"],
    },
  };
}
