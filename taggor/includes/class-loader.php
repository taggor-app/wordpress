<?php
/**
 * Loading the Taggor snippet on public pages.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Adds the loader of the chosen site, `<origin>/s/<site key>.js`, once to every public page.
 *
 * It goes through `wp_enqueue_script_module`: WordPress prints script modules after the page's
 * import map, and a module is deferred, so the loader never runs before the parser reached that
 * map. A module printed before the import map makes Firefox ignore the map and breaks the
 * WordPress blocks that use it.
 * Nothing is ever printed by hand, and no Taggor request is made by the server: with Taggor
 * down, the page is the same page with one script that does not load.
 */
final class Loader {

	public const MODULE_ID      = 'taggor-loader';
	public const DEFAULT_ORIGIN = 'https://cdn.taggorcdn.com';

	/**
	 * The stored settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * The per-page switch.
	 *
	 * @var Page_Opt_Out
	 */
	private $opt_out;

	/**
	 * Creates the loader.
	 *
	 * @param Settings     $settings The stored settings.
	 * @param Page_Opt_Out $opt_out  The per-page switch.
	 */
	public function __construct( Settings $settings, Page_Opt_Out $opt_out ) {
		$this->settings = $settings;
		$this->opt_out  = $opt_out;
	}

	/**
	 * Hooks the enqueue. Side effects: one `add_action`.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * The origin that serves the loader.
	 *
	 * The `taggor_loader_origin` filter replaces it, for a Taggor installation other than the
	 * public one; a value that is not an origin is ignored.
	 *
	 * @return string An origin without a trailing slash.
	 */
	public static function origin(): string {
		/**
		 * Filters the origin the Taggor loader is served from.
		 *
		 * @param string $origin `https://cdn.taggorcdn.com`.
		 */
		$filtered = apply_filters( 'taggor_loader_origin', self::DEFAULT_ORIGIN );
		return Api_Client::checked_origin( $filtered, self::DEFAULT_ORIGIN );
	}

	/**
	 * The address of the chosen site's loader.
	 *
	 * @return string|null The URL, or null when no site is chosen.
	 */
	public function url(): ?string {
		$site = $this->settings->site();
		return null === $site ? null : self::origin() . '/s/' . $site['site_key'] . '.js';
	}

	/**
	 * Enqueues the loader on the page being built, unless no site is chosen or the page turned
	 * Taggor off. The `null` version keeps WordPress from adding `?ver=` to the address.
	 */
	public function enqueue(): void {
		$url = $this->url();
		if ( null === $url || $this->opt_out->applies_to_current_request() ) {
			return;
		}
		wp_enqueue_script_module( self::MODULE_ID, $url, array(), null );
	}
}
