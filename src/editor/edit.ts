/**
 * The Taggor block in the editor: pick one of the components attached to the site,
 * fill its props in the sidebar, and see the real component in the canvas.
 *
 * The view only wires the pure parts together: `catalog.ts` reads the plugin's REST routes,
 * `block-state.ts` decides what to tell the person, `prop-fields.ts` turns the manifest's props
 * into the form, `preview.ts` puts the tag and the loader in the canvas. Whatever Taggor answers,
 * the block stays editable and the post stays intact: an unknown component, or Taggor being down,
 * is a notice above the same saved tag.
 */
import { blockNotices, selectedComponent, type BlockNotice, type Loaded } from "./block-state.ts";
import { readCatalog, readDefinition, type Catalog, type ComponentDefinition } from "./catalog.ts";
import { readEditorConfig, type EditorConfig } from "./config.ts";
import { ensureLoader, mountPreview } from "./preview.ts";
import { PropControl } from "./prop-control.ts";
import {
  orphanAttributes,
  propFields,
  savedAttributes,
  savedContent,
  type PropField,
  type SavedAttributes,
} from "./prop-fields.ts";
import { isComponentTag } from "../shared/index.ts";
import {
  __,
  apiFetch,
  Button,
  createElement,
  Disabled,
  InspectorControls,
  Notice,
  PanelBody,
  Placeholder,
  RichText,
  SelectControl,
  Spinner,
  sprintf,
  useBlockProps,
  useEffect,
  useRef,
  useState,
  type BlockEditProps,
  type Rendered,
} from "./wordpress.ts";

/** The configuration the plugin wrote for the editor script. */
function editorConfig(): EditorConfig {
  return readEditorConfig((globalThis as { taggorBlockEditor?: unknown }).taggorBlockEditor);
}

/** Reads the catalog once, when the block appears. */
function useCatalog(): Loaded<Catalog> {
  const [catalog, setCatalog] = useState<Loaded<Catalog>>("loading");
  useEffect(() => {
    let current = true;
    void readCatalog(apiFetch).then((result) => {
      if (current) setCatalog(result);
    });
    return () => {
      current = false;
    };
  }, []);
  return catalog;
}

/** Reads what a component declares, again whenever another component is picked. */
function useDefinition(componentId: string | undefined): Loaded<ComponentDefinition> | undefined {
  const [definition, setDefinition] = useState<Loaded<ComponentDefinition> | undefined>(undefined);
  useEffect(() => {
    if (componentId === undefined) {
      setDefinition(undefined);
      return undefined;
    }
    let current = true;
    setDefinition("loading");
    void readDefinition(apiFetch, componentId).then((result) => {
      if (current) setDefinition(result);
    });
    return () => {
      current = false;
    };
  }, [componentId]);
  return definition;
}

/** The sentence of a notice. */
function noticeText(notice: BlockNotice): string {
  switch (notice.kind) {
    case "catalog-failed":
    case "definition-failed":
      return notice.message !== ""
        ? notice.message
        : __(
            "The list of Taggor components could not be read. Reload the editor to try again.",
            "taggor",
          );
    case "detached":
      return sprintf(
        /* translators: %s: the tag of a component, such as faq-accordion. */
        __(
          "The component %s is not attached to the Taggor site any more. Visitors see only what the page puts in its place. Attach it again in Taggor, or choose another component.",
          "taggor",
        ),
        notice.tag,
      );
    case "not-live":
      return __(
        "This component is not live on this website: it is turned off, archived or has no published version for this environment in Taggor.",
        "taggor",
      );
  }
}

/** The canvas preview: the component's tag, kept in step with the saved attributes. */
function Preview({ tag, attributes }: { tag: string; attributes: SavedAttributes }): Rendered {
  const container = useRef<HTMLDivElement>(null);
  const { loaderUrl } = editorConfig();
  // The attributes object is new on every render; its JSON is what tells a real change.
  const signature = JSON.stringify(attributes);
  useEffect(() => {
    const node = container.current;
    if (node === null) return undefined;
    ensureLoader(node.ownerDocument, loaderUrl);
    mountPreview(node, tag, attributes);
    return undefined;
    // `attributes` is read through `signature`.
  }, [tag, signature, loaderUrl]);
  // `Disabled` keeps clicks from reaching the component, so a click selects the block.
  return createElement(
    Disabled,
    null,
    createElement("div", { ref: container, className: "taggor-block-preview" }),
  );
}

/**
 * The text that goes inside the component's tag. Stored as a block attribute (not as inner
 * blocks), so a block saved before it existed stays valid, and written into the page's HTML by
 * the server, where it is there before any script runs.
 */
function ContentField({
  value,
  onChange,
}: {
  value: string;
  onChange: (content: string) => void;
}): Rendered {
  return createElement(RichText, {
    tagName: "div",
    className: "taggor-block-content",
    value,
    onChange,
    allowedFormats: ["core/bold", "core/italic", "core/link"],
    placeholder: __("Text inside the component (optional)", "taggor"),
    "aria-label": __("Text inside the component", "taggor"),
  });
}

/** The component picker: the attached components by tag, or a spinner while they load. */
function Picker({
  catalog,
  value,
  onChange,
}: {
  catalog: Loaded<Catalog>;
  value: string;
  onChange: (tag: string) => void;
}): Rendered {
  if (catalog === "loading") return createElement(Spinner, null);
  if (!catalog.ok) return null;
  const tags = catalog.value.components.map((component) => component.tag);
  return createElement(SelectControl, {
    label: __("Component", "taggor"),
    value,
    __nextHasNoMarginBottom: true,
    __next40pxDefaultSize: true,
    options: [
      { label: __("Choose a component", "taggor"), value: "" },
      // A saved component the site no longer has stays selectable, so opening the sidebar never
      // changes the post.
      ...(value !== "" && !tags.includes(value) ? [{ label: value, value }] : []),
      ...tags.map((tag) => ({ label: tag, value: tag })),
    ],
    onChange,
  });
}

/** The attributes the current version does not declare, with a button that removes them. */
function Orphans({
  names,
  attributes,
  onChange,
}: {
  names: readonly string[];
  attributes: SavedAttributes;
  onChange: (attributes: SavedAttributes) => void;
}): Rendered {
  if (names.length === 0) return null;
  const remove = (): void => {
    onChange(
      Object.fromEntries(Object.entries(attributes).filter(([name]) => !names.includes(name))),
    );
  };
  return createElement(
    "div",
    { className: "taggor-orphan-attributes" },
    createElement(
      "p",
      null,
      sprintf(
        /* translators: %s: a list of HTML attribute names. */
        __("Saved attributes the current version of the component does not declare: %s.", "taggor"),
        names.join(", "),
      ),
    ),
    createElement(Button, { variant: "secondary", onClick: remove }, __("Remove them", "taggor")),
  );
}

/** The sidebar panel with one control per prop of the chosen component. */
function PropsPanel({
  definition,
  attributes,
  onChange,
}: {
  definition: Loaded<ComponentDefinition> | undefined;
  attributes: SavedAttributes;
  onChange: (attributes: SavedAttributes) => void;
}): Rendered {
  const loaded = definition !== undefined && definition !== "loading" && definition.ok;
  const fields: PropField[] = loaded ? propFields(definition.value.props) : [];
  return createElement(
    PanelBody,
    { title: __("Props", "taggor") },
    definition === "loading" ? createElement(Spinner, null) : null,
    loaded && fields.length === 0
      ? createElement("p", null, __("This component has no props.", "taggor"))
      : null,
    ...fields.map((field) =>
      createElement(PropControl, { key: field.name, field, attributes, onChange }),
    ),
    createElement(Orphans, {
      names: fields.length > 0 ? orphanAttributes(fields, attributes) : [],
      attributes,
      onChange,
    }),
  );
}

/** What the block shows before the plugin is connected to a site. */
function NotConnected({ settingsUrl }: { settingsUrl: string | null }): Rendered {
  return createElement(
    Placeholder,
    {
      label: __("Taggor component", "taggor"),
      instructions: __(
        "Taggor is not connected to a site. An administrator connects it in Settings, Taggor.",
        "taggor",
      ),
    },
    settingsUrl === null
      ? null
      : createElement(
          Button,
          { variant: "primary", href: settingsUrl },
          __("Open the Taggor settings", "taggor"),
        ),
  );
}

/**
 * The block's `edit`.
 *
 * Inputs: the editor's block props; the saved `component` and `attributes` are untrusted and read
 * through `isComponentTag`, `savedAttributes` and `savedContent`. Output: the block in the canvas (a placeholder
 * with the picker until a component is chosen, then the live preview, under the notices of
 * `blockNotices`) and its sidebar (the picker and one control per prop). Side effects: reads the
 * plugin's REST routes, and `setAttributes` when the person picks a component or edits a prop.
 */
export function Edit({ attributes, setAttributes }: BlockEditProps): Rendered {
  const blockProps = useBlockProps();
  const config = editorConfig();
  const tag = isComponentTag(attributes["component"]) ? attributes["component"] : "";
  const saved = savedAttributes(attributes["attributes"]);
  const catalog = useCatalog();
  const definition = useDefinition(selectedComponent(catalog, tag)?.id);

  if (config.loaderUrl === null) {
    return createElement(
      "div",
      blockProps,
      createElement(NotConnected, { settingsUrl: config.settingsUrl }),
    );
  }

  const pick = (next: string): void => {
    // Another component has other props: its attributes start empty.
    if (next !== tag) setAttributes({ component: next, attributes: {} });
  };
  const save = (next: SavedAttributes): void => {
    setAttributes({ attributes: next });
  };
  const content = savedContent(attributes["content"]);
  const picker = createElement(Picker, { catalog, value: tag, onChange: pick });

  return createElement(
    "div",
    blockProps,
    createElement(
      InspectorControls,
      null,
      createElement(PanelBody, { title: __("Component", "taggor") }, picker),
      tag === ""
        ? null
        : createElement(PropsPanel, { definition, attributes: saved, onChange: save }),
    ),
    ...blockNotices(tag, catalog, definition).map((notice) =>
      createElement(
        Notice,
        { key: notice.kind, status: "warning", isDismissible: false },
        noticeText(notice),
      ),
    ),
    tag === ""
      ? createElement(
          Placeholder,
          {
            label: __("Taggor component", "taggor"),
            instructions: __(
              "Choose one of the components attached to your Taggor site.",
              "taggor",
            ),
          },
          picker,
        )
      : createElement(Preview, { tag, attributes: saved }),
    tag === ""
      ? null
      : createElement(ContentField, {
          value: content,
          onChange: (next: string) => {
            setAttributes({ content: next });
          },
        }),
  );
}
