/**
 * The props form of the Taggor block, as data: which control each declared prop gets,
 * what a control shows for the saved attributes, and what an edit does to them.
 *
 * Pure, and built on the component contract's own prop type catalog (`@taggor/contract/zod-free`),
 * the code the browser runtime reads attributes with: a value the editor accepts is a value the
 * component accepts, and the attribute text the block saves is the text the runtime parses. The
 * block stores attribute text (or `true` for an HTML boolean), never typed values, so the PHP
 * side writes it without knowing any prop type.
 */
import {
  attributeToValue,
  PROP_NAME_PATTERN,
  propAttributeName,
  propTypeCatalog,
  valueToAttribute,
  type PropDeclaration,
  type ValueProblem,
} from "@taggor/contract/zod-free";

/** What the block saves for one attribute: its text, or `true` for a present HTML boolean. */
export type AttributeValue = string | true;

/** The block's saved attributes of a component, by attribute name. */
export type SavedAttributes = Readonly<Record<string, AttributeValue>>;

/** The control of a prop: `enum` is a select, `boolean` a toggle, arrays and objects JSON text. */
export type FieldControl = "text" | "number" | "toggle" | "select" | "json";

/** One prop of the form. */
export interface PropField {
  /** The prop's name in the manifest (`maxValue`). */
  readonly name: string;
  /** The HTML attribute it is written as (`max-value`). */
  readonly attribute: string;
  readonly control: FieldControl;
  /** The manifest's description of the prop, or an empty string. */
  readonly description: string;
  /** The declared default as the control would show it, or null without one. */
  readonly defaultText: string | null;
  /** The values of an `enum` prop, in declared order; empty for the other controls. */
  readonly options: readonly string[];
  readonly declaration: PropDeclaration;
}

/** The outcome of an edit: the attributes to save, or why the input was refused. */
export type FieldEdit =
  | { readonly ok: true; readonly attributes: SavedAttributes }
  | { readonly ok: false; readonly problem: ValueProblem };

const CONTROLS: Readonly<Record<PropDeclaration["type"], FieldControl>> = {
  string: "text",
  number: "number",
  boolean: "toggle",
  enum: "select",
  color: "text",
  url: "text",
  date: "text",
  array: "json",
  object: "json",
};

function isRecord(value: unknown): value is Record<string, unknown> {
  return typeof value === "object" && value !== null && !Array.isArray(value);
}

/** A declaration whose `type` the catalog knows; its options are checked by the catalog itself. */
function isDeclaration(value: unknown): value is PropDeclaration {
  return (
    isRecord(value) && typeof value["type"] === "string" && Object.hasOwn(CONTROLS, value["type"])
  );
}

function defaultText(declaration: PropDeclaration): string | null {
  if (declaration.type === "boolean" || declaration.default === undefined) return null;
  return valueToAttribute(declaration, declaration.default);
}

/**
 * The form of a component: one field per declared prop the editor can show.
 *
 * Inputs: the `props` of a component manifest as the plugin's REST route returns it (untrusted
 * JSON). Output: the fields in declared order. A prop whose name is not a prop name, or whose
 * type this release of the contract does not know (a newer contract minor), is left out: the
 * component then uses its default. Errors: never throws. Side effects: none.
 */
export function propFields(props: unknown): PropField[] {
  if (!isRecord(props)) return [];
  const fields: PropField[] = [];
  for (const [name, declaration] of Object.entries(props)) {
    if (!PROP_NAME_PATTERN.test(name) || !isDeclaration(declaration)) continue;
    fields.push({
      name,
      attribute: propAttributeName(name),
      control: CONTROLS[declaration.type],
      description: typeof declaration.description === "string" ? declaration.description : "",
      defaultText: defaultText(declaration),
      options:
        declaration.type === "enum" && Array.isArray(declaration.values)
          ? declaration.values.filter((value) => typeof value === "string")
          : [],
      declaration,
    });
  }
  return fields;
}

/**
 * What a field's control shows for the saved attributes.
 *
 * Inputs: the field and the block's saved attributes. Output: for a toggle, whether the attribute
 * is present; for every other control, the saved text, or an empty string when the attribute is
 * not saved (the component then uses its default). Errors: none. Side effects: none.
 */
export function fieldValue(field: PropField, attributes: SavedAttributes): string | boolean {
  const saved = Object.hasOwn(attributes, field.attribute)
    ? attributes[field.attribute]
    : undefined;
  if (field.control === "toggle") return saved !== undefined;
  return typeof saved === "string" ? saved : "";
}

function without(attributes: SavedAttributes, name: string): SavedAttributes {
  return Object.fromEntries(Object.entries(attributes).filter(([key]) => key !== name));
}

/**
 * Applies what the person typed or picked in a field.
 *
 * Inputs: the field, the saved attributes and the control's input (a boolean for a toggle, text
 * otherwise). Output: `{ ok: true, attributes }` with a new attributes object (the input is never
 * changed): a toggle adds or removes the bare attribute; empty text removes the attribute; other
 * text is parsed by the prop's own rule and saved in the form the runtime writes it (`1.50`
 * becomes `1.5`). Text the declaration refuses gives `{ ok: false, problem }` and nothing to
 * save. Errors: never throws. Side effects: none.
 */
export function applyFieldInput(
  field: PropField,
  attributes: SavedAttributes,
  input: string | boolean,
): FieldEdit {
  if (field.control === "toggle") {
    return {
      ok: true,
      attributes:
        input === true
          ? { ...without(attributes, field.attribute), [field.attribute]: true }
          : without(attributes, field.attribute),
    };
  }
  const raw = typeof input === "string" ? input : "";
  // A string prop keeps its spaces: they may be the value. Every other text form ignores them.
  const text = field.declaration.type === "string" ? raw : raw.trim();
  if (text === "") return { ok: true, attributes: without(attributes, field.attribute) };
  const parsed = attributeToValue(field.declaration, text);
  if ("problem" in parsed) return { ok: false, problem: parsed.problem };
  const written = valueToAttribute(field.declaration, parsed.value);
  // Only JSON over the attribute limit serializes to nothing.
  if (written === null) return { ok: false, problem: "too-long" };
  return {
    ok: true,
    attributes: { ...without(attributes, field.attribute), [field.attribute]: written },
  };
}

/**
 * The saved attributes no field of the form owns, by name.
 *
 * Inputs: the fields and the saved attributes. Output: the names, sorted: attributes of props a
 * newer version of the component removed, which the block keeps writing until the person removes
 * them. Errors: none. Side effects: none.
 */
export function orphanAttributes(
  fields: readonly PropField[],
  attributes: SavedAttributes,
): string[] {
  const owned = new Set(fields.map((field) => field.attribute));
  return Object.keys(attributes)
    .filter((name) => !owned.has(name))
    .sort();
}

/** The prop types the form handles, for the tests that must cover every one. */
export const FIELD_PROP_TYPES = Object.keys(propTypeCatalog) as PropDeclaration["type"][];

/**
 * The saved attributes of a block, read from its untrusted `attributes` attribute.
 *
 * Inputs: whatever the post holds. Output: the entries whose value is text or `true`; anything
 * else (a number typed by hand into the block's JSON, a nested object) is dropped, as the server
 * render drops it. Errors: none. Side effects: none.
 */
export function savedAttributes(raw: unknown): SavedAttributes {
  if (!isRecord(raw)) return {};
  return Object.fromEntries(
    Object.entries(raw).filter(
      (entry): entry is [string, AttributeValue] =>
        typeof entry[1] === "string" || entry[1] === true,
    ),
  );
}

/**
 * The saved content of a block, read from its untrusted `content` attribute.
 *
 * Inputs: whatever the post holds. Output: the text when it is a string, an empty string
 * otherwise (a block saved before the content existed has none). The server filters it with
 * `wp_kses_post` before it writes it inside the tag. Errors: none. Side effects: none.
 */
export function savedContent(raw: unknown): string {
  return typeof raw === "string" ? raw : "";
}
