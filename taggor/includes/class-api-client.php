<?php
/**
 * The plugin's client of the Taggor API.
 *
 * @package Taggor
 */

namespace Taggor;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Reads from the public Taggor API (`/v1`) with the stored API key, through the WordPress HTTP
 * API. Read-only: three `GET` operations, which need the permissions `sites:read` and
 * `components:read` and nothing else.
 *
 * Every method returns the decoded data or a `WP_Error` whose code is one of the `ERROR_*`
 * constants; none throws, prints or logs. The key travels only in the `Authorization` header of a
 * request to the API's own origin, and redirects are not followed, so it never reaches another
 * host. The request names the plugin in its `User-Agent` instead of WordPress's default, which
 * carries the address of the site.
 */
final class Api_Client {

	public const DEFAULT_BASE_URL = 'https://api.taggor.dev';

	/** The key was refused (revoked, mistyped, of another Taggor installation). */
	public const ERROR_UNAUTHORIZED = 'taggor_unauthorized';
	/** The key lacks a permission the operation needs. */
	public const ERROR_FORBIDDEN = 'taggor_forbidden';
	/** The site or the component does not exist for this key's workspace. */
	public const ERROR_NOT_FOUND = 'taggor_not_found';
	/** The API could not be reached, timed out, refused by rate or failed (429, 5xx). */
	public const ERROR_UNAVAILABLE = 'taggor_unavailable';
	/** The API answered something this client does not understand. */
	public const ERROR_INVALID_RESPONSE = 'taggor_invalid_response';

	private const TIMEOUT_SECONDS    = 8;
	private const MAX_RESPONSE_BYTES = 5242880;
	private const PAGE_SIZE          = 100;
	private const MAX_PAGES          = 5;

	/**
	 * Versions carry their whole manifest, so their pages are smaller.
	 */
	private const VERSION_PAGE_SIZE = 20;

	/**
	 * Origin of the API, without a trailing slash.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * The API key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * Sent as the `User-Agent` of every request.
	 *
	 * @var string
	 */
	private $user_agent;

	/**
	 * Creates the client.
	 *
	 * @param string $base_url   Origin of the API (`https://api.taggor.dev`).
	 * @param string $api_key    The API key.
	 * @param string $user_agent The `User-Agent` of the requests.
	 */
	public function __construct( string $base_url, string $api_key, string $user_agent ) {
		$this->base_url   = untrailingslashit( $base_url );
		$this->api_key    = $api_key;
		$this->user_agent = $user_agent;
	}

	/**
	 * The origin a filter may replace the API's or the loader's with.
	 *
	 * `https` on any host; plain `http` only on a loopback name, where a local Taggor runs. A
	 * value with a path, a query, credentials or another scheme is refused.
	 *
	 * @param mixed  $candidate What the filter returned.
	 * @param string $fallback  The origin to use when the candidate is refused.
	 * @return string The candidate without a trailing slash, or the fallback.
	 */
	public static function checked_origin( $candidate, string $fallback ): string {
		if ( ! is_string( $candidate ) ) {
			return $fallback;
		}
		$candidate = untrailingslashit( $candidate );
		if ( 1 === preg_match( '#^https://[a-z0-9](?:[a-z0-9.-]*[a-z0-9])?(?::[0-9]{1,5})?$#D', $candidate ) ) {
			return $candidate;
		}
		if ( 1 === preg_match( '#^http://(?:localhost|127\.0\.0\.1)(?::[0-9]{1,5})?$#D', $candidate ) ) {
			return $candidate;
		}
		return $fallback;
	}

	/**
	 * Lists the sites of the key's workspace (`GET /v1/sites`), following the pages.
	 *
	 * @return array|WP_Error The `Site` objects, at most 500 of them, or the error.
	 */
	public function list_sites() {
		return $this->pages( '/v1/sites', self::PAGE_SIZE, null );
	}

	/**
	 * Lists the components attached to a site (`GET /v1/sites/{site_id}/components`).
	 *
	 * @param string $site_id The id of the site.
	 * @return array|WP_Error The `SiteComponent` objects, or the error.
	 */
	public function list_site_components( string $site_id ) {
		$body = $this->get( '/v1/sites/' . rawurlencode( $site_id ) . '/components', array() );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		return self::rows_of( $body );
	}

	/**
	 * Finds one version of a component (`GET /v1/components/{id}/versions`, newest first).
	 *
	 * The API has no route for a single version, so the list is read until the version shows up.
	 *
	 * @param string $component_id The id of the component.
	 * @param string $version_id   The id of the version.
	 * @return array|WP_Error The `ComponentVersion`, or the error: `ERROR_NOT_FOUND` when the
	 *                        version is not among the newest 100.
	 */
	public function find_version( string $component_id, string $version_id ) {
		$path  = '/v1/components/' . rawurlencode( $component_id ) . '/versions';
		$found = $this->pages( $path, self::VERSION_PAGE_SIZE, $version_id );
		if ( is_wp_error( $found ) ) {
			return $found;
		}
		if ( null === $found ) {
			return new WP_Error( self::ERROR_NOT_FOUND, 'version not found' );
		}
		return $found;
	}

	/**
	 * Reads a paginated list.
	 *
	 * @param string      $path      The path of the list.
	 * @param int         $page_size Rows per page.
	 * @param string|null $wanted_id With an id: stop at the row with this `id` and return it (or
	 *                               null when no page has it). Without: return every row.
	 * @return array|WP_Error|null
	 */
	private function pages( string $path, int $page_size, ?string $wanted_id ) {
		$rows   = array();
		$cursor = null;
		for ( $page = 0; $page < self::MAX_PAGES; $page++ ) {
			$query = array( 'limit' => $page_size );
			if ( null !== $cursor ) {
				$query['cursor'] = $cursor;
			}
			$body = $this->get( $path, $query );
			if ( is_wp_error( $body ) ) {
				return $body;
			}
			$page_rows = self::rows_of( $body );
			if ( is_wp_error( $page_rows ) ) {
				return $page_rows;
			}
			foreach ( $page_rows as $row ) {
				if ( null !== $wanted_id && ( $row['id'] ?? null ) === $wanted_id ) {
					return $row;
				}
				$rows[] = $row;
			}
			$cursor = $body['next_cursor'] ?? null;
			if ( ! is_string( $cursor ) || '' === $cursor || true !== ( $body['has_more'] ?? false ) ) {
				break;
			}
		}
		return null === $wanted_id ? $rows : null;
	}

	/**
	 * The `data` rows of a list answer.
	 *
	 * @param array $body The decoded answer.
	 * @return array|WP_Error The rows that are objects, or `ERROR_INVALID_RESPONSE` without a `data` list.
	 */
	private static function rows_of( array $body ) {
		if ( ! isset( $body['data'] ) || ! is_array( $body['data'] ) ) {
			return new WP_Error( self::ERROR_INVALID_RESPONSE, 'the answer has no data list' );
		}
		return array_values( array_filter( $body['data'], 'is_array' ) );
	}

	/**
	 * One `GET` request.
	 *
	 * @param string $path  The path, starting with `/v1/`.
	 * @param array  $query Query parameters.
	 * @return array|WP_Error The decoded JSON object, or the error. Side effects: one HTTP request.
	 */
	private function get( string $path, array $query ) {
		$url      = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $query ) ), $this->base_url . $path );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'             => self::TIMEOUT_SECONDS,
				'redirection'         => 0,
				'limit_response_size' => self::MAX_RESPONSE_BYTES,
				'user-agent'          => $this->user_agent,
				'headers'             => array(
					'Accept'        => 'application/json',
					'Authorization' => 'Bearer ' . $this->api_key,
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( self::ERROR_UNAVAILABLE, 'the request failed' );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $status ) {
			return new WP_Error( self::error_code_of( $status ), 'the API answered ' . $status );
		}
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( self::ERROR_INVALID_RESPONSE, 'the answer is not a JSON object' );
		}
		return $body;
	}

	/**
	 * The error code of a status other than 200.
	 *
	 * @param int $status The HTTP status.
	 * @return string One of the `ERROR_*` constants.
	 */
	private static function error_code_of( int $status ): string {
		if ( 401 === $status ) {
			return self::ERROR_UNAUTHORIZED;
		}
		if ( 403 === $status ) {
			return self::ERROR_FORBIDDEN;
		}
		if ( 404 === $status ) {
			return self::ERROR_NOT_FOUND;
		}
		if ( 429 === $status || $status >= 500 ) {
			return self::ERROR_UNAVAILABLE;
		}
		return self::ERROR_INVALID_RESPONSE;
	}
}
