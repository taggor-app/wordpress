<?php
/**
 * The plugin's REST routes for the block editor.
 *
 * @package Taggor
 */

namespace Taggor;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * `GET /wp-json/taggor/v1/components` and `GET /wp-json/taggor/v1/components/<id>`: what the
 * block editor shows about the chosen site, read from Taggor by the server with the stored API
 * key. The browser never sees the key and never talks to the Taggor API.
 *
 * Both routes need a signed-in user who can `edit_posts`. With cookie authentication WordPress
 * itself demands the REST nonce (`X-WP-Nonce`): without it the request counts as signed out and
 * the answer is 401. A problem on Taggor's side is never answered as 401 or 403, which the editor
 * would read as its own session having ended.
 */
final class Rest_Controller {

	public const ROUTE_NAMESPACE = 'taggor/v1';

	/**
	 * The component catalog.
	 *
	 * @var Component_Catalog
	 */
	private $catalog;

	/**
	 * The stored settings.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * Creates the controller.
	 *
	 * @param Component_Catalog $catalog  The component catalog.
	 * @param Settings          $settings The stored settings.
	 */
	public function __construct( Component_Catalog $catalog, Settings $settings ) {
		$this->catalog  = $catalog;
		$this->settings = $settings;
	}

	/**
	 * Hooks the routes. Side effects: one `add_action`.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers the two routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/components',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_components' ),
				'permission_callback' => array( $this, 'can_read' ),
			)
		);
		register_rest_route(
			self::ROUTE_NAMESPACE,
			'/components/(?P<id>cmp_[0-9a-hjkmnp-tv-z]{26})',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_component' ),
				'permission_callback' => array( $this, 'can_read' ),
				'args'                => array(
					'id' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Who may call the routes: anyone who can edit posts, the people who see the block.
	 *
	 * @return bool
	 */
	public function can_read(): bool {
		return current_user_can( 'edit_posts' );
	}

	/**
	 * `GET /components`: the chosen site and its attached components.
	 *
	 * @return WP_REST_Response|WP_Error `{ site: { name, environment }, components: [ { id, tag,
	 *                                   enabled, archived, served } ] }`, or the error with its
	 *                                   HTTP status.
	 */
	public function list_components() {
		$components = $this->catalog->components();
		if ( is_wp_error( $components ) ) {
			return self::rest_error( $components );
		}
		$site = $this->settings->site();
		return new WP_REST_Response(
			array(
				'site'       => array(
					'name'        => null === $site ? '' : $site['name'],
					'environment' => null === $site ? '' : $site['environment'],
				),
				'components' => array_map(
					static function ( array $component ): array {
						return array(
							'id'       => $component['id'],
							'tag'      => $component['tag'],
							'enabled'  => $component['enabled'],
							'archived' => $component['archived'],
							'served'   => null !== $component['version_id'],
						);
					},
					$components
				),
			)
		);
	}

	/**
	 * `GET /components/<id>`: what the served version of one component declares.
	 *
	 * @param WP_REST_Request $request The request; `id` matched the route's pattern.
	 * @return WP_REST_Response|WP_Error `{ id, tag, title, description, props }`, or the error.
	 */
	public function get_component( WP_REST_Request $request ) {
		$definition = $this->catalog->definition( (string) $request['id'] );
		if ( is_wp_error( $definition ) ) {
			return self::rest_error( $definition );
		}
		// An empty PHP array would be JSON `[]`; the editor expects an object of props.
		$definition['props'] = (object) $definition['props'];
		return new WP_REST_Response( $definition );
	}

	/**
	 * The REST form of a catalog or API error: a stable code, a translated message, a status.
	 *
	 * Taggor refusing the key is a 502 here, never 401 or 403: those would tell the editor that
	 * the WordPress session ended.
	 *
	 * @param WP_Error $error The error of `Component_Catalog` or `Api_Client`.
	 * @return WP_Error
	 */
	private static function rest_error( WP_Error $error ): WP_Error {
		$code     = (string) $error->get_error_code();
		$statuses = array(
			Component_Catalog::ERROR_NOT_CONNECTED => 409,
			Component_Catalog::ERROR_NOT_ATTACHED  => 404,
			Component_Catalog::ERROR_NOT_SERVED    => 404,
			Api_Client::ERROR_UNAUTHORIZED         => 502,
			Api_Client::ERROR_FORBIDDEN            => 502,
			Api_Client::ERROR_NOT_FOUND            => 404,
			Api_Client::ERROR_UNAVAILABLE          => 503,
		);
		if ( ! isset( $statuses[ $code ] ) ) {
			$code = Api_Client::ERROR_INVALID_RESPONSE;
		}
		return new WP_Error( $code, Messages::of_error( $code ), array( 'status' => $statuses[ $code ] ?? 502 ) );
	}
}
