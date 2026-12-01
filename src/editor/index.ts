/**
 * The editor script of the `taggor/component` block, the entry `scripts/build.ts`
 * bundles into `blocks/component/index.js`. The block's name, attributes and texts come from
 * `block.json`, which the plugin registers on the server; here it only gets its `edit`. `save`
 * returns nothing: the block is dynamic and PHP writes its HTML on every view.
 */
import { Edit } from "./edit.ts";
import { registerBlockType } from "./wordpress.ts";

registerBlockType("taggor/component", { edit: Edit, save: () => null });
