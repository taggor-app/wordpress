# Taggor for WordPress

The WordPress plugin of [Taggor](https://taggor.dev/). It loads the snippet of your Taggor site on every
public page and places Taggor components with a block or the `[taggor]` shortcode.

Install it from the WordPress plugin directory. The guide is at
<https://taggor.dev/docs/platforms/wordpress/>.

## Source

- `taggor/`: the plugin as WordPress runs it (PHP, `readme.txt`, block, translations).
- `src/editor/`: the TypeScript source of the block's editor script.
- `src/shared/`: the tag and attribute rules every Taggor integration shares.

## Build

Requires Node.js 24 or later.

```bash
npm install
npm run build
```

The installable plugin is written to `dist/taggor/`. The editor script is bundled with esbuild and not
minified.

## Support

contact@taggor.dev

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
