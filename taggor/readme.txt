=== Taggor ===
Contributors: taggor
Tags: components, embed, shortcode, block, web components
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Load the snippet of your Taggor site and place Taggor components with a block or a shortcode.

== Description ==

Taggor is where AI agents publish components for websites: your agent writes a component (a form, a calculator, a banner, a whole section), Taggor builds, hosts and versions it, and one snippet per site delivers it. This plugin connects a WordPress site to a site of your Taggor workspace.

* **The snippet, once on every public page.** The plugin adds the loader of your Taggor site to every public page. A checkbox in the editor turns it off for one page.
* **A block.** The "Taggor component" block lists the components attached to your Taggor site, builds a form from the props each component declares, and shows the real component in the editor. Text typed under the component goes inside its tag in the page's HTML, like the content of the shortcode.
* **A shortcode.** `[taggor component="faq-accordion" multiple /]` writes the component's tag anywhere a shortcode works, page builders included. Every other attribute becomes an attribute of the tag.
* **Production and Staging.** A Taggor site has two environments. Choose Production on the live website and Staging on a test copy.
* **Your site keeps working when Taggor does not answer.** Public pages never wait for Taggor: the server makes no request to Taggor while it builds a page.

A new version of a component reaches your pages without editing them: the block and the shortcode store the component's tag and its props, never its code.

You need a Taggor account (https://taggor.dev/) and an API key with the permissions "Read sites" and "Read components".

== External services ==

This plugin connects your website to Taggor, a service of Haftware. It does nothing without it. Two kinds of requests are made.

**1. The visitor's browser loads your Taggor site's snippet and components from the Taggor CDN (cdn.taggorcdn.com).**

On every public page, unless you turned Taggor off for that page, the browser requests the loader script of the Taggor site you chose, and then the code of each Taggor component the page uses. These are ordinary browser requests: Taggor's servers receive the visitor's IP address, the browser's user agent and the address of the page that made the request. The loader sets no cookies and uses no browser storage. Taggor counts page views per site and reports loading errors of components. A component can send what it was built to send: the events its author chose to measure, and the data of a form a visitor submits through it. You, as the owner of the website, decide which components run on it.

**2. Your server reads your Taggor workspace from the Taggor API (api.taggor.dev).**

When an administrator opens Settings, Taggor, and when someone opens the block editor, the plugin asks the Taggor API for the list of your sites, the components attached to the chosen site and the props those components declare. Each request carries your API key and the name and version of this plugin. No visitor data, no content of your website and not your website's address are sent. Public pages never trigger these requests.

Taggor's terms of service: https://taggor.dev/legal/terms
Taggor's privacy policy: https://taggor.dev/legal/privacy

== Installation ==

1. Install the plugin and activate it.
2. In the Taggor portal, open Settings, API keys, and create a key with only the permissions "Read sites" and "Read components".
3. In WordPress, open Settings, Taggor, paste the key and press Connect.
4. Choose your Taggor site and its environment (Production for the live website, Staging for a test copy) and press Save.
5. In the Taggor portal, make sure the address of this website is in the allowed domains of that environment of the site.
6. Add the "Taggor component" block to a page, or paste a shortcode such as `[taggor component="faq-accordion" /]`.

== Frequently Asked Questions ==

= What happens to my pages if Taggor is unavailable? =

They load as usual. The server never calls Taggor while it builds a public page. A component that cannot load shows what the page put inside its tag (its fallback content), or nothing.

= Where is my API key stored? Can a visitor see it? =

The key is stored in the options table of your WordPress site and is used only by your server, to read from the Taggor API. It is never printed in a page, in the block editor or in the settings screen, which shows only the key's first characters. Create the key with only the two read permissions, so it cannot change anything in Taggor. Disconnecting, or deleting the plugin, removes it.

= How do I write a component's props in the shortcode? =

As attributes, in the form the component documents: `[taggor component="promo-banner" headline="Spring sale" cta-url="https://example.com/sale" /]`. A prop named `ctaUrl` is the attribute `cta-url`. A yes-or-no prop is written as a bare word: `[taggor component="faq-accordion" open /]`.

= How do I give a component fallback content? =

In the block, type it in the text area under the component. In a shortcode, write it between `[taggor component="faq-accordion"]` and `[/taggor]`. Either way it becomes the content of the component's tag, written into the page by your server, so it is in the HTML before any script runs, and a visitor sees it until the component loads. The block filters the text the way WordPress filters post content, and it never becomes an attribute. Keep the closing slash on every short shortcode of that page (`[taggor … /]`): without it, WordPress reads everything up to the next `[/taggor]` as the content of the first one.

= A component does not appear. =

Open Settings, Taggor. The screen says when this website's address is not in the allowed domains of the Taggor site, and whether each component has a published version for the chosen environment. If a cache or optimization plugin is active, clear its cache.

= Does it work with page builders and cache plugins? =

Yes. The shortcode works in any builder that runs shortcodes, and the loader is marked so that optimization plugins leave it alone.

= Does it work on a multisite network? =

Yes. Each site of the network has its own connection and its own Taggor site. Connecting a site lets that Taggor workspace's components run on its pages, so only users WordPress allows to add unfiltered HTML can open the Taggor settings: on a network, the super admin. The same holds on a single site that sets `DISALLOW_UNFILTERED_HTML`.

== Screenshots ==

1. Settings, Taggor: paste an API key that only reads, and press Connect.
2. Choose your Taggor site and its environment; the screen lists the components that run on this website, each with its shortcode.
3. The "Taggor component" block in the block editor: pick a component, fill its props, and see the real component in the canvas.
4. The public page, with the component loaded by your Taggor site's snippet.

== Changelog ==

= 0.1.0 =
* First release: the snippet on every public page, the Taggor component block, the `[taggor]` shortcode, Production and Staging.
