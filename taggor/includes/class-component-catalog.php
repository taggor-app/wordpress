<?php
/**
 * The components of the chosen Taggor site, cached.
 *
 * @package Taggor
 */

namespace Taggor;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * What the settings screen and the block editor know about the chosen site: its attached
 * components, and for one component the props its served version declares.
 *
 * Only the admin and the editor's REST routes call this; a public page never does. The list is
 * kept for five minutes in a transient, so opening the editor does not call Taggor every time. A
 * version is immutable, so what a version declares is kept for a day, by version id. Both
 * transients have fixed names: `forget` and the uninstall remove them without a search.
 */
final class Component_Catalog {

	public const TRANSIENT_COMPONENTS  = 'taggor_components';
	public const TRANSIENT_DEFINITIONS = 'taggor_definitions';

	/** No API key or no site chosen yet. */
	public const ERROR_NOT_CONNECTED = 'taggor_not_connected';
	/** The component is not attached to the site. */
	public const ERROR_NOT_ATTACHED = 'taggor_not_attached';
	/** The component has no version in the site's environment yet. */
	public const ERROR_NOT_SERVED = 'taggor_not_served';

	private const LIST_TTL        = 5 * MINUTE_IN_SECONDS;
	private const DEFINITIONS_TTL = DAY_IN_SECONDS;
	private const MAX_DEFINITIONS = 100;

	/**
	 * The stored settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Builds the API client for a key: `fn( string $api_key ): Api_Client`.
	 *
	 * @var callable
	 */
	private $client_factory;

	/**
	 * Creates the catalog.
	 *
	 * @param Settings $settings       The stored settings.
	 * @param callable $client_factory `fn( string $api_key ): Api_Client`.
	 */
	public function __construct( Settings $settings, callable $client_factory ) {
		$this->settings       = $settings;
		$this->client_factory = $client_factory;
	}

	/**
	 * The components attached to the chosen site.
	 *
	 * @return array|WP_Error A list of `id`, `tag`, `enabled`, `archived` and `version_id` (the
	 *                        version the site's environment serves, or null before the first
	 *                        promote), or an error: `ERROR_NOT_CONNECTED`, or one of the API
	 *                        client's. Side effects: at most one API request, and the transient.
	 */
	public function components() {
		$site    = $this->settings->site();
		$api_key = $this->settings->api_key();
		if ( null === $site || '' === $api_key ) {
			return new WP_Error( self::ERROR_NOT_CONNECTED, 'no site chosen' );
		}

		$cached = get_transient( self::TRANSIENT_COMPONENTS );
		if ( is_array( $cached )
			&& ( $cached['site_id'] ?? null ) === $site['id']
			&& ( $cached['environment'] ?? null ) === $site['environment']
			&& is_array( $cached['components'] ?? null )
		) {
			return $cached['components'];
		}

		$rows = $this->client( $api_key )->list_site_components( $site['id'] );
		if ( is_wp_error( $rows ) ) {
			return $rows;
		}
		$components = array();
		foreach ( $rows as $row ) {
			$component = self::component_of( $row, $site['environment'] );
			if ( null !== $component ) {
				$components[] = $component;
			}
		}
		set_transient(
			self::TRANSIENT_COMPONENTS,
			array(
				'site_id'     => $site['id'],
				'environment' => $site['environment'],
				'components'  => $components,
			),
			self::LIST_TTL
		);
		return $components;
	}

	/**
	 * What the served version of one attached component declares.
	 *
	 * @param string $component_id The id of the component.
	 * @return array|WP_Error `id`, `tag`, `title`, `description` and `props` (prop name to its
	 *                        declaration, as the component manifest has it), or an error:
	 *                        `ERROR_NOT_ATTACHED`, `ERROR_NOT_SERVED`, or one of `components()`.
	 *                        Side effects: at most two API requests, and the transients.
	 */
	public function definition( string $component_id ) {
		$components = $this->components();
		if ( is_wp_error( $components ) ) {
			return $components;
		}
		$component = null;
		foreach ( $components as $candidate ) {
			if ( $candidate['id'] === $component_id ) {
				$component = $candidate;
				break;
			}
		}
		if ( null === $component ) {
			return new WP_Error( self::ERROR_NOT_ATTACHED, 'the component is not attached to the site' );
		}
		if ( null === $component['version_id'] ) {
			return new WP_Error( self::ERROR_NOT_SERVED, 'the component has no version in this environment' );
		}

		$definitions = get_transient( self::TRANSIENT_DEFINITIONS );
		$definitions = is_array( $definitions ) ? $definitions : array();
		$version_id  = $component['version_id'];
		if ( ! isset( $definitions[ $version_id ] ) || ! is_array( $definitions[ $version_id ] ) ) {
			$version = $this->client( $this->settings->api_key() )->find_version( $component_id, $version_id );
			if ( is_wp_error( $version ) ) {
				return $version;
			}
			$definitions[ $version_id ] = self::definition_of( $version );
			// Oldest first out: a site rarely has this many components in use at once.
			$definitions = array_slice( $definitions, -self::MAX_DEFINITIONS, null, true );
			set_transient( self::TRANSIENT_DEFINITIONS, $definitions, self::DEFINITIONS_TTL );
		}

		return array(
			'id'  => $component['id'],
			'tag' => $component['tag'],
		) + $definitions[ $version_id ];
	}

	/**
	 * Drops both caches: the next read asks Taggor again.
	 */
	public function forget(): void {
		delete_transient( self::TRANSIENT_COMPONENTS );
		delete_transient( self::TRANSIENT_DEFINITIONS );
	}

	/**
	 * The API client for a key.
	 *
	 * @param string $api_key The API key.
	 * @return Api_Client
	 */
	private function client( string $api_key ): Api_Client {
		return ( $this->client_factory )( $api_key );
	}

	/**
	 * One component of the list, from a `SiteComponent` of the API.
	 *
	 * @param array  $row         The decoded `SiteComponent`.
	 * @param string $environment The site's environment.
	 * @return array|null The entry, or null for a row without an id or a component tag.
	 */
	private static function component_of( array $row, string $environment ): ?array {
		$id  = $row['component_id'] ?? null;
		$tag = $row['tag'] ?? null;
		if ( ! is_string( $id ) || 1 !== preg_match( '/^cmp_[0-9a-hjkmnp-tv-z]{26}$/D', $id ) || ! Tag_Renderer::is_tag( $tag ) ) {
			return null;
		}
		$version_id = $row[ $environment ]['served_version_id'] ?? null;
		return array(
			'id'         => $id,
			'tag'        => $tag,
			'enabled'    => true === ( $row['enabled'] ?? false ),
			'archived'   => true === ( $row['archived'] ?? false ),
			'version_id' => is_string( $version_id ) && '' !== $version_id ? $version_id : null,
		);
	}

	/**
	 * What the editor needs from a `ComponentVersion` of the API.
	 *
	 * @param array $version The decoded version.
	 * @return array `title`, `description` and `props`.
	 */
	private static function definition_of( array $version ): array {
		$manifest = is_array( $version['manifest'] ?? null ) ? $version['manifest'] : array();
		$props    = is_array( $manifest['props'] ?? null ) ? $manifest['props'] : array();
		return array(
			'title'       => is_string( $manifest['title'] ?? null ) ? $manifest['title'] : '',
			'description' => is_string( $manifest['description'] ?? null ) ? $manifest['description'] : '',
			'props'       => array_filter( $props, 'is_array' ),
		);
	}
}
