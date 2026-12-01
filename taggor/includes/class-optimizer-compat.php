<?php
/**
 * Keeping cache and optimization plugins away from the loader.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Plugins that combine, minify, defer or delay JavaScript can change when the loader runs, or
 * rewrite its tag. The loader is one small external module that is already deferred, so there is
 * nothing for them to gain: this class marks its tag with the opt-out attributes those tools
 * document and adds the loader's host to their exclusion filters. Every hook here belongs to
 * another plugin and does nothing when that plugin is absent.
 */
final class Optimizer_Compat {

	/**
	 * The `id` WordPress gives the loader's script tag: the module id and `-js-module`.
	 */
	private const SCRIPT_TAG_ID = Loader::MODULE_ID . '-js-module';

	/**
	 * Hooks the attribute filter and the exclusion filters. Side effects: `add_filter` calls.
	 */
	public function register(): void {
		add_filter( 'wp_script_attributes', array( $this, 'mark_loader_tag' ) );

		// Autoptimize: a comma-separated list of text to look for in a script.
		add_filter( 'autoptimize_filter_js_exclude', array( $this, 'append_host_to_text_list' ) );
		// LiteSpeed Cache: JS Excludes, and JS Deferred / Delayed Excludes.
		add_filter( 'litespeed_optimize_js_excludes', array( $this, 'append_host' ) );
		add_filter( 'litespeed_optm_js_defer_exc', array( $this, 'append_host' ) );
		// SiteGround Speed Optimizer: external hosts left out of JavaScript combination.
		add_filter( 'sgo_javascript_combine_excluded_external_paths', array( $this, 'append_host' ) );
		// WP Rocket: external JavaScript left out of minification, and of delayed execution.
		add_filter( 'rocket_minify_excluded_external_js', array( $this, 'append_host' ) );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'append_host' ) );
		// W3 Total Cache: whether one script tag goes through its JavaScript minify.
		add_filter( 'w3tc_minify_js_do_tag_minification', array( $this, 'skip_loader_tag' ), 10, 2 );
	}

	/**
	 * Adds the opt-out attributes to the loader's script tag, and to no other tag.
	 *
	 * @param mixed $attributes The attributes WordPress is about to print for one script tag.
	 * @return mixed The same attributes; for the loader, with the opt-outs first
	 *               (`data-cfasync` only counts before `src`).
	 */
	public function mark_loader_tag( $attributes ) {
		if ( ! is_array( $attributes ) || self::SCRIPT_TAG_ID !== ( $attributes['id'] ?? null ) ) {
			return $attributes;
		}
		return array(
			// Cloudflare Rocket Loader.
			'data-cfasync'     => 'false',
			// WP Rocket, Delay JavaScript Execution.
			'nowprocket'       => true,
			// LiteSpeed Cache.
			'data-no-optimize' => '1',
			'data-no-defer'    => '1',
		) + $attributes;
	}

	/**
	 * Appends the loader's host to an exclusion list.
	 *
	 * @param mixed $exclusions The other plugin's list.
	 * @return mixed The list with the host; a value that is not a list is returned untouched.
	 */
	public function append_host( $exclusions ) {
		if ( ! is_array( $exclusions ) ) {
			return $exclusions;
		}
		$exclusions[] = self::loader_host();
		return $exclusions;
	}

	/**
	 * Appends the loader's host to a comma-separated exclusion list.
	 *
	 * @param mixed $exclusions The other plugin's list, as text.
	 * @return mixed The text with the host; a value that is not text is returned untouched.
	 */
	public function append_host_to_text_list( $exclusions ) {
		if ( ! is_string( $exclusions ) ) {
			return $exclusions;
		}
		return '' === trim( $exclusions ) ? self::loader_host() : $exclusions . ', ' . self::loader_host();
	}

	/**
	 * Answers "no" for the loader's script tag, and what was decided for any other tag.
	 *
	 * @param mixed $minify     What the other plugin decided so far.
	 * @param mixed $script_tag The HTML of the script tag being judged.
	 * @return mixed False for a tag loaded from the loader's origin; `$minify` otherwise.
	 */
	public function skip_loader_tag( $minify, $script_tag = '' ) {
		if ( is_string( $script_tag ) && false !== strpos( $script_tag, Loader::origin() . '/s/' ) ) {
			return false;
		}
		return $minify;
	}

	/**
	 * The host of the loader's origin (`cdn.taggorcdn.com`).
	 *
	 * @return string
	 */
	private static function loader_host(): string {
		return (string) wp_parse_url( Loader::origin(), PHP_URL_HOST );
	}
}
