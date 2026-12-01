<?php
/**
 * Removing everything the plugin stored.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Run by `uninstall.php` when the plugin is deleted: the two options, the two transients and the
 * per-page switch are removed, on every site of a multisite network. Deactivating the plugin
 * removes nothing.
 */
final class Uninstaller {

	/**
	 * Removes the plugin's data from the whole installation.
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::clean_current_site();
			return;
		}
		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::clean_current_site();
			restore_current_blog();
		}
	}

	/**
	 * Removes the plugin's data from the current site.
	 */
	public static function clean_current_site(): void {
		delete_option( Settings::OPTION_API_KEY );
		delete_option( Settings::OPTION_SITE );
		delete_transient( Component_Catalog::TRANSIENT_COMPONENTS );
		delete_transient( Component_Catalog::TRANSIENT_DEFINITIONS );
		delete_post_meta_by_key( Page_Opt_Out::META_KEY );
	}
}
