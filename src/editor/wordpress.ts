/**
 * The WordPress editor packages the Taggor block uses, read from the `wp` global and typed as far
 * as the block uses them. The one module of the editor script that touches `wp`.
 *
 * WordPress serves its packages on the editor page as scripts that set `wp.<name>`
 * (`wp.blockEditor` is the script `wp-block-editor`). The block's script is loaded after the ones
 * listed in `index.asset.php`, and the build writes that list from the `wp.<name>` reads of this
 * very file (`src/build/wordpress-externals.ts`), so a package used here is always a package
 * loaded first. The packages are not npm dependencies: installing them for their types alone
 * would add several hundred packages to the lockfile, and the browser test of the block
 * (`tests/e2e/block.e2e.ts`) proves this surface against a real WordPress.
 */

/** What a component returns: an opaque React element, text, or nothing. */
export type Rendered = object | string | null;

/** A component: props in, rendered out. */
export type Component<P = Record<string, unknown>> = (props: P) => Rendered;

/** What the editor gives a block's `edit`. */
export interface BlockEditProps {
  /** The block's attributes as the post holds them: untrusted. */
  readonly attributes: Readonly<Record<string, unknown>>;
  readonly setAttributes: (attributes: Record<string, unknown>) => void;
  readonly isSelected: boolean;
}

/**
 * The part of the `wp` global the block reads. Every function is declared as a property, not a
 * method: the exports below take them off their objects, and none of them reads `this`.
 */
interface WordPress {
  readonly element: {
    readonly createElement: (
      type: string | Component<never> | object,
      props?: Record<string, unknown> | null,
      ...children: unknown[]
    ) => object;
    readonly useState: <T>(initial: T) => [T, (next: T) => void];
    /** An effect returns its cleanup, or nothing. */
    readonly useEffect: (effect: () => (() => void) | undefined, deps?: readonly unknown[]) => void;
    readonly useRef: <T>(initial: T | null) => { current: T | null };
  };
  readonly blocks: {
    readonly registerBlockType: (
      name: string,
      settings: { edit: Component<BlockEditProps>; save: () => Rendered },
    ) => unknown;
  };
  readonly blockEditor: {
    readonly useBlockProps: (props?: Record<string, unknown>) => Record<string, unknown>;
    readonly InspectorControls: object;
    readonly RichText: object;
  };
  readonly components: Readonly<
    Record<
      | "Button"
      | "Disabled"
      | "Notice"
      | "PanelBody"
      | "Placeholder"
      | "SelectControl"
      | "Spinner"
      | "TextareaControl"
      | "TextControl"
      | "ToggleControl",
      object
    >
  >;
  readonly i18n: {
    /** The translation of a text of a text domain. */
    readonly __: (text: string, domain: string) => string;
    readonly sprintf: (format: string, ...values: (string | number)[]) => string;
  };
  /** A path of the site's REST API in, the decoded JSON out; rejects with the route's JSON error. */
  readonly apiFetch: (options: { path: string }) => Promise<unknown>;
}

declare const wp: WordPress;

export const { createElement, useEffect, useRef, useState } = wp.element;
export const { registerBlockType } = wp.blocks;
export const { InspectorControls, RichText, useBlockProps } = wp.blockEditor;
export const {
  Button,
  Disabled,
  Notice,
  PanelBody,
  Placeholder,
  SelectControl,
  Spinner,
  TextareaControl,
  TextControl,
  ToggleControl,
} = wp.components;
export const { __, sprintf } = wp.i18n;
export const { apiFetch } = wp;
