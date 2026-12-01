<?php
/**
 * The plugin's error texts.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * One sentence per error code of `Api_Client` and `Component_Catalog`, shown by the settings
 * screen and sent by the REST routes, so the two never word the same problem differently.
 */
final class Messages {

	/**
	 * The text of an error code.
	 *
	 * @param string $code One of the `ERROR_*` constants; any other code reads as an answer the
	 *                     plugin does not understand.
	 * @return string The translated sentence, not escaped.
	 */
	public static function of_error( string $code ): string {
		switch ( $code ) {
			case Component_Catalog::ERROR_NOT_CONNECTED:
				return __( 'Taggor is not connected to a site. Connect it in Settings, Taggor.', 'taggor' );
			case Component_Catalog::ERROR_NOT_ATTACHED:
				return __( 'This component is not attached to the Taggor site any more.', 'taggor' );
			case Component_Catalog::ERROR_NOT_SERVED:
				return __( 'This component has no published version for the environment of this site.', 'taggor' );
			case Api_Client::ERROR_UNAUTHORIZED:
				return __( 'Taggor refused the API key. It may have been revoked: create a new key in the Taggor portal and connect again.', 'taggor' );
			case Api_Client::ERROR_FORBIDDEN:
				return __( 'The API key lacks a permission. Create a key with the permissions Read sites and Read components.', 'taggor' );
			case Api_Client::ERROR_NOT_FOUND:
				return __( 'This site or component was not found in Taggor.', 'taggor' );
			case Api_Client::ERROR_UNAVAILABLE:
				return __( 'Taggor is unavailable right now. Your pages and the components already on them keep working; try again in a few minutes.', 'taggor' );
			default:
				return __( 'Taggor gave an answer this plugin does not understand. Update the plugin.', 'taggor' );
		}
	}
}
