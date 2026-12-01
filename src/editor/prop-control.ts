/**
 * One control of the Taggor block's props form: the WordPress control a prop's type
 * calls for, with the text being typed kept apart from what the block saves, so a value the
 * component would refuse is shown with its reason and never saved.
 */

import { problemText } from "./problem-text.ts";
import {
  applyFieldInput,
  fieldValue,
  type PropField,
  type SavedAttributes,
} from "./prop-fields.ts";
import {
  __,
  createElement,
  SelectControl,
  sprintf,
  TextareaControl,
  TextControl,
  ToggleControl,
  useState,
  type Rendered,
} from "./wordpress.ts";

/** Props of `PropControl`. */
export interface PropControlProps {
  readonly field: PropField;
  /** The block's saved attributes. */
  readonly attributes: SavedAttributes;
  /** Saves the attributes after an accepted edit. */
  readonly onChange: (attributes: SavedAttributes) => void;
}

/**
 * The input type of a text control, by prop type. A number stays a text input (with the decimal
 * keyboard): a `number` input hands the script an empty string for text it cannot read, and the
 * form could not tell "cleared" from "refused".
 */
function inputType(field: PropField): string {
  if (field.declaration.type === "date") return "date";
  if (field.declaration.type === "url") return "url";
  return "text";
}

/**
 * What the block still holds while the control shows a refused value: the last accepted text, or
 * the component's default when the attribute is not saved. Said next to the reason, so nobody
 * publishes a value other than the one on screen without knowing.
 */
function keptText(saved: string | boolean): string {
  return typeof saved === "string" && saved !== ""
    ? /* translators: %s: the value of a component prop that the block keeps. */
      sprintf(__("The block keeps %s.", "taggor"), saved)
    : __("The block keeps the component's default.", "taggor");
}

/** The line under a control: the prop's description and its default. */
function helpText(field: PropField): string {
  const parts = [field.description];
  if (field.defaultText !== null && field.defaultText !== "") {
    /* translators: %s: the default value of a component prop. */
    parts.push(sprintf(__("Default: %s", "taggor"), field.defaultText));
  }
  return parts.filter((part) => part !== "").join(" ");
}

/**
 * The control of one prop.
 *
 * Inputs: the field, the saved attributes and the save callback. Output: a `SelectControl` for an
 * `enum`, a `ToggleControl` for a `boolean`, a `TextareaControl` for JSON and a `TextControl`
 * otherwise. Typing calls `onChange` only with attributes the prop's declaration accepts; a
 * refused value stays in the control with the reason under it, and the block keeps what it had.
 * Side effects: none besides `onChange`.
 */
export function PropControl({ field, attributes, onChange }: PropControlProps): Rendered {
  const saved = fieldValue(field, attributes);
  // The text being typed; null while it is the saved value.
  const [draft, setDraft] = useState<string | null>(null);
  // The reason the typed text was refused; null while the control shows the saved value.
  const [problem, setProblem] = useState<string | null>(null);

  const edit = (input: string | boolean): void => {
    const result = applyFieldInput(field, attributes, input);
    if (result.ok) {
      setDraft(null);
      setProblem(null);
      onChange(result.attributes);
    } else {
      setDraft(typeof input === "string" ? input : null);
      setProblem(problemText(result.problem));
    }
  };

  const shared = {
    label: field.name,
    help: problem === null ? helpText(field) : `${problem} ${keptText(saved)}`,
    className: problem === null ? "taggor-prop" : "taggor-prop taggor-prop--refused",
    "aria-invalid": problem !== null,
    __nextHasNoMarginBottom: true,
  };

  if (field.control === "toggle") {
    return createElement(ToggleControl, { ...shared, checked: saved === true, onChange: edit });
  }
  const value = draft ?? (typeof saved === "string" ? saved : "");
  if (field.control === "select") {
    return createElement(SelectControl, {
      ...shared,
      __next40pxDefaultSize: true,
      value,
      options: [
        { label: __("Default", "taggor"), value: "" },
        ...field.options.map((option) => ({ label: option, value: option })),
      ],
      onChange: edit,
    });
  }
  if (field.control === "json") {
    return createElement(TextareaControl, { ...shared, value, onChange: edit });
  }
  return createElement(TextControl, {
    ...shared,
    __next40pxDefaultSize: true,
    type: inputType(field),
    ...(field.control === "number" ? { inputMode: "decimal" } : {}),
    value,
    onChange: edit,
  });
}
