<?php
/**
 * What the plugin stores in `wp_options`.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * The two options of the plugin, per site of a multisite network (WordPress keeps options per
 * site): the API key and the chosen Taggor site.
 *
 * The API key is a secret: it lives in its own option, not autoloaded, so only the settings
 * screen and the editor's REST routes ever read it, and nothing here returns it for display
 * (`api_key_hint` gives the prefix the Taggor portal shows too). The chosen site holds public data
 * only (the site key goes into the page's HTML) and is autoloaded, because every public page needs
 * it. Everything read back is checked again: a damaged option counts as not set.
 */
final class Settings {

	public const OPTION_API_KEY = 'taggor_api_key';
	public const OPTION_SITE    = 'taggor_site';

	public const ENVIRONMENT_PRODUCTION = 'production';
	public const ENVIRONMENT_STAGING    = 'staging';

	/**
	 * Characters of an API key kept for display: `tgr_live_` and the first eight of the body, the
	 * same prefix the Taggor portal lists the key by.
	 */
	private const API_KEY_HINT_LENGTH = 17;

	/**
	 * Whether a text has the shape of a Taggor API key (`tgr_live_…`, or `tgr_test_…` on a local
	 * Taggor). The shape only: whether the key works is the API's answer.
	 *
	 * @param mixed $value The candidate.
	 * @return bool
	 */
	public static function is_api_key( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^tgr_(?:live|test)_[0-9A-Za-z]{38}$/D', $value );
	}

	/**
	 * Whether a text is the id of a Taggor site (`st_` and 26 characters), not its site key.
	 *
	 * @param mixed $value The candidate.
	 * @return bool
	 */
	public static function is_site_id( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^st_[0-9a-hjkmnp-tv-z]{26}$/D', $value );
	}

	/**
	 * Whether a text is a site key (`st_` and ten characters), the public id inside the snippet.
	 *
	 * @param mixed $value The candidate.
	 * @return bool
	 */
	public static function is_site_key( $value ): bool {
		return is_string( $value ) && 1 === preg_match( '/^st_[a-z2-7]{10}$/D', $value );
	}

	/**
	 * Whether a text names one of the two environments of a site.
	 *
	 * @param mixed $value The candidate.
	 * @return bool
	 */
	public static function is_environment( $value ): bool {
		return self::ENVIRONMENT_PRODUCTION === $value || self::ENVIRONMENT_STAGING === $value;
	}

	/**
	 * The stored API key.
	 *
	 * @return string The key, or an empty string when none is stored or the stored value is not a key.
	 */
	public function api_key(): string {
		$key = get_option( self::OPTION_API_KEY, '' );
		return self::is_api_key( $key ) ? $key : '';
	}

	/**
	 * What may be shown of the stored key: its first characters, never the secret part.
	 *
	 * @return string `tgr_live_abcdefgh`, or an empty string without a key.
	 */
	public function api_key_hint(): string {
		return substr( $this->api_key(), 0, self::API_KEY_HINT_LENGTH );
	}

	/**
	 * Stores the API key, not autoloaded.
	 *
	 * @param string $key A key `is_api_key` accepts; anything else is ignored.
	 * @return bool Whether the key was accepted.
	 */
	public function save_api_key( string $key ): bool {
		if ( ! self::is_api_key( $key ) ) {
			return false;
		}
		update_option( self::OPTION_API_KEY, $key, false );
		return true;
	}

	/**
	 * The chosen Taggor site.
	 *
	 * @return array|null `id`, `name`, `environment`, `site_key` (the key of that environment) and
	 *                    `allowed_domains` (a list of strings), or null when no site is chosen or
	 *                    the stored value is damaged.
	 */
	public function site(): ?array {
		$site = get_option( self::OPTION_SITE, null );
		if ( ! is_array( $site )
			|| ! self::is_site_id( $site['id'] ?? null )
			|| ! self::is_site_key( $site['site_key'] ?? null )
			|| ! self::is_environment( $site['environment'] ?? null )
		) {
			return null;
		}
		$domains = is_array( $site['allowed_domains'] ?? null ) ? $site['allowed_domains'] : array();
		return array(
			'id'              => $site['id'],
			'name'            => is_string( $site['name'] ?? null ) ? $site['name'] : '',
			'environment'     => $site['environment'],
			'site_key'        => $site['site_key'],
			'allowed_domains' => array_values( array_filter( $domains, 'is_string' ) ),
		);
	}

	/**
	 * Stores the chosen site from a site of the Taggor API (`GET /v1/sites`).
	 *
	 * @param array  $api_site    One `Site` of the API, already decoded.
	 * @param string $environment `production` or `staging`: which of the site's two keys this
	 *                            WordPress site loads.
	 * @return bool False, storing nothing, when the site or the environment is not well formed.
	 */
	public function save_site( array $api_site, string $environment ): bool {
		$site_key = $api_site[ $environment . '_site_key' ] ?? null;
		if ( ! self::is_environment( $environment )
			|| ! self::is_site_id( $api_site['id'] ?? null )
			|| ! self::is_site_key( $site_key )
		) {
			return false;
		}
		$domains = $api_site[ $environment . '_allowed_domains' ] ?? array();
		$domains = is_array( $domains ) ? array_filter( $domains, 'is_string' ) : array();
		update_option(
			self::OPTION_SITE,
			array(
				'id'              => $api_site['id'],
				'name'            => self::name_of( $api_site['name'] ?? '' ),
				'environment'     => $environment,
				'site_key'        => $site_key,
				'allowed_domains' => array_values( array_map( 'sanitize_text_field', $domains ) ),
			),
			true
		);
		return true;
	}

	/**
	 * The name of a site as stored: the text Taggor gave, valid UTF-8, trimmed and capped.
	 *
	 * Kept as written (a site may be named `A <B> & C`): it is never markup, because every
	 * place that shows it escapes it.
	 *
	 * @param mixed $name The `name` of a `Site` of the API.
	 * @return string At most 200 characters; an empty string for anything that is not text.
	 */
	private static function name_of( $name ): string {
		if ( ! is_string( $name ) ) {
			return '';
		}
		$name = trim( wp_check_invalid_utf8( $name ) );
		return function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 200 ) : substr( $name, 0, 200 );
	}

	/**
	 * Forgets the chosen site and keeps the API key: no page loads Taggor until a site is chosen.
	 */
	public function forget_site(): void {
		delete_option( self::OPTION_SITE );
	}

	/**
	 * Removes both options: the plugin is disconnected and no page loads Taggor any more.
	 */
	public function clear(): void {
		delete_option( self::OPTION_API_KEY );
		delete_option( self::OPTION_SITE );
	}
}
