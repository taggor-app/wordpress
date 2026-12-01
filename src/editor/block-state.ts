/**
 * What the Taggor block has to tell the person editing, decided from what the plugin's
 * REST routes answered. Pure: `edit.ts` turns each notice into a sentence and a WordPress notice.
 *
 * The rule behind every case: the block never breaks the post. Whatever Taggor answers, the saved
 * tag and attributes stay; the editor only says what a visitor will get.
 */
import type { Catalog, CatalogComponent, CatalogResult, ComponentDefinition } from "./catalog.ts";

/** A read that has not answered yet, or its outcome. */
export type Loaded<T> = "loading" | CatalogResult<T>;

/** One thing to tell the person editing. */
export type BlockNotice =
  /** The list of components could not be read; `message` is the route's own sentence or empty. */
  | { readonly kind: "catalog-failed"; readonly message: string }
  /** The saved component is not attached to the Taggor site any more. */
  | { readonly kind: "detached"; readonly tag: string }
  /** The component is attached but a visitor does not get it: off, archived or never published. */
  | { readonly kind: "not-live" }
  /** The props of the component could not be read; `message` as above. */
  | { readonly kind: "definition-failed"; readonly message: string };

/**
 * The component of the catalog the block shows.
 * Inputs: the catalog read and the saved tag. Output: the attached component with that tag, or
 * `undefined` while the catalog is loading, failed, or has no such component.
 */
export function selectedComponent(
  catalog: Loaded<Catalog>,
  tag: string,
): CatalogComponent | undefined {
  if (catalog === "loading" || !catalog.ok) return undefined;
  return catalog.value.components.find((candidate) => candidate.tag === tag);
}

/**
 * The notices of a block.
 *
 * Inputs: the saved tag (empty while no component is chosen), the catalog read and the definition
 * read (`undefined` when no component is selected). Output: at most two notices, in the order to
 * show them. While the catalog loads there is nothing to say. A failed catalog is the only notice.
 * A component that is not live explains itself, so its failed definition (it has no served
 * version to read) is not reported as well. Errors: none. Side effects: none.
 */
export function blockNotices(
  tag: string,
  catalog: Loaded<Catalog>,
  definition: Loaded<ComponentDefinition> | undefined,
): BlockNotice[] {
  if (catalog === "loading") return [];
  if (!catalog.ok) return [{ kind: "catalog-failed", message: catalog.failure.message }];
  if (tag === "") return [];
  const component = selectedComponent(catalog, tag);
  if (component === undefined) return [{ kind: "detached", tag }];
  if (!component.enabled || component.archived || !component.served) return [{ kind: "not-live" }];
  if (definition !== undefined && definition !== "loading" && !definition.ok) {
    return [{ kind: "definition-failed", message: definition.failure.message }];
  }
  return [];
}
