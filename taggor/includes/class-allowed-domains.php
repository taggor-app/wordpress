<?php
/**
 * Whether this WordPress site's address is one the Taggor site allows.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * The allowed-domain rule of Taggor, for the settings screen's warning only: Taggor's edge is
 * what enforces it, in the browser. A Production key loads components only on the domains listed
 * for Production; a Staging key on its own list plus `localhost` and `127.0.0.1`.
 *
 * An entry is a hostname, which also covers its `www.` form, or `*.base`, which covers exactly
 * one label under `base`.
 */
final class Allowed_Domains {

	/**
	 * Hostnames a Staging key always allows.
	 */
	private const STAGING_FIXED = array( 'localhost', '127.0.0.1' );

	/**
	 * Whether a hostname is covered.
	 *
	 * @param string $hostname    The hostname of this site (no scheme, no port).
	 * @param array  $allowed     The entries of the chosen environment, as Taggor stores them.
	 * @param string $environment `production` or `staging`.
	 * @return bool|null True or false, or null when this code cannot tell (an address with
	 *                   characters outside ASCII, which Taggor compares in punycode): the caller
	 *                   then says nothing.
	 */
	public static function covers( string $hostname, array $allowed, string $environment ): ?bool {
		$host = rtrim( strtolower( $hostname ), '.' );
		if ( '' === $host || 1 !== preg_match( '/^[a-z0-9.-]+$/D', $host ) ) {
			return null;
		}
		if ( Settings::ENVIRONMENT_STAGING === $environment && in_array( $host, self::STAGING_FIXED, true ) ) {
			return true;
		}
		$plain = 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
		foreach ( $allowed as $entry ) {
			if ( ! is_string( $entry ) ) {
				continue;
			}
			if ( 0 !== strpos( $entry, '*.' ) ) {
				if ( $entry === $plain || $entry === $host ) {
					return true;
				}
				continue;
			}
			$suffix = substr( $entry, 1 );
			$length = strlen( $host ) - strlen( $suffix );
			if ( $length > 0 && substr( $host, $length ) === $suffix && false === strpos( substr( $host, 0, $length ), '.' ) ) {
				return true;
			}
		}
		return false;
	}
}
