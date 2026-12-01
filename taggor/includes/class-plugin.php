<?php
/**
 * The plugin's composition root.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the plugin's objects and registers their hooks. The only place that knows every class.
 */
final class Plugin {

	public const VERSION = '0.1.0';

	/**
	 * Starts the plugin. Called once, by the plugin's entry file.
	 *
	 * Side effects: registers hooks; nothing is read, written or requested at load time.
	 *
	 * @param string $plugin_file Absolute path of the plugin's entry file.
	 */
	public static function boot( string $plugin_file ): void {
		$plugin_dir = dirname( $plugin_file );
		$settings   = new Settings();
		$catalog    = new Component_Catalog( $settings, array( self::class, 'api_client' ) );
		$opt_out    = new Page_Opt_Out();
		$loader     = new Loader( $settings, $opt_out );

		$opt_out->register();
		$loader->register();
		( new Optimizer_Compat() )->register();
		( new Shortcode() )->register();
		( new Block( $plugin_dir, $loader ) )->register();
		( new Rest_Controller( $catalog, $settings ) )->register();
		( new Admin_Page( $settings, $catalog, array( self::class, 'api_client' ), plugin_basename( $plugin_file ) ) )->register();

		add_action(
			'init',
			static function () use ( $plugin_file ): void {
				load_plugin_textdomain( 'taggor', false, dirname( plugin_basename( $plugin_file ) ) . '/languages' );
			}
		);
	}

	/**
	 * The API client for a key, on the API origin of this installation.
	 *
	 * The `taggor_api_url` filter replaces the origin, for a Taggor installation other than the
	 * public one; a value that is not an origin is ignored.
	 *
	 * @param string $api_key The API key.
	 * @return Api_Client
	 */
	public static function api_client( string $api_key ): Api_Client {
		/**
		 * Filters the origin of the Taggor API.
		 *
		 * @param string $origin `https://api.taggor.dev`.
		 */
		$filtered = apply_filters( 'taggor_api_url', Api_Client::DEFAULT_BASE_URL );
		return new Api_Client(
			Api_Client::checked_origin( $filtered, Api_Client::DEFAULT_BASE_URL ),
			$api_key,
			'Taggor-WordPress/' . self::VERSION
		);
	}
}
