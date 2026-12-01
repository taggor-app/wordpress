/**
 * `npm run build`: assembles the installable plugin in
 * `dist/taggor/`, the folder a WordPress site gets.
 *
 *   1. copies `taggor/` as it is (PHP, readme.txt, block.json, the editor stylesheet, languages);
 *   2. bundles the block's editor script, `src/editor/index.ts`, into
 *      `dist/taggor/blocks/component/index.js` with esbuild: one classic script, not minified
 *      (the WordPress.org directory asks for readable code) and without esbuild's source-path
 *      comments, so the same sources give the same bytes. The WordPress packages are not
 *      bundled: the script reads them from the `wp` global (`src/editor/wordpress.ts`);
 *   3. writes `index.asset.php` next to it, with the script handles of the packages that module
 *      reads (`src/build/wordpress-externals.ts`) and a content hash as the version.
 *
 * Output: the folder, with its content replaced on every run. Errors: an esbuild error (an import
 * that does not resolve included) fails the build. Nothing outside `dist/` is written.
 */
import { createHash } from "node:crypto";
import { cpSync, mkdirSync, readdirSync, readFileSync, rmSync, writeFileSync } from "node:fs";
import { join } from "node:path";

import { withoutSourcePaths } from "../src/shared/source-paths.ts";
import { build } from "esbuild";

import { assetPhp, wordpressHandles } from "../src/build/wordpress-externals.ts";

const root = join(import.meta.dirname, "..");
const out = join(root, "dist", "taggor");
const blockOut = join(out, "blocks", "component");

// Emptied, not removed: a local WordPress that mounts this folder keeps seeing it.
mkdirSync(out, { recursive: true });
for (const entry of readdirSync(out)) rmSync(join(out, entry), { recursive: true, force: true });
cpSync(join(root, "taggor"), out, { recursive: true });

const result = await build({
  entryPoints: [join(root, "src", "editor", "index.ts")],
  bundle: true,
  format: "iife",
  platform: "browser",
  target: "es2020",
  minify: false,
  // The shared rules resolve to their TypeScript sources wherever they are installed, so every
  // checkout of the plugin bundles the same code byte for byte.
  conditions: ["taggor-source"],
  legalComments: "none",
  write: false,
  outfile: join(blockOut, "index.js"),
  banner: {
    js: "/* The editor script of the Taggor component block, built from the plugin's TypeScript sources. The WordPress packages are read from the wp global. */",
  },
  logLevel: "warning",
});

const output = result.outputFiles[0];
if (output === undefined) throw new Error("esbuild wrote no output");
const script = withoutSourcePaths(output.text);
const handles = wordpressHandles(readFileSync(join(root, "src", "editor", "wordpress.ts"), "utf8"));
writeFileSync(join(blockOut, "index.js"), script);
const version = createHash("sha256").update(script).digest("hex").slice(0, 20);
writeFileSync(join(blockOut, "index.asset.php"), assetPhp(handles, version));

console.log(
  `wordpress-plugin: dist/taggor ready (editor script ${String(Buffer.byteLength(script))} bytes, depends on ${handles.join(", ")})`,
);
