<?php
/**
 * Class loader of the plugin.
 *
 * @package Taggor
 */

namespace Taggor;

defined( 'ABSPATH' ) || exit;

/**
 * Maps `Taggor\Some_Class` to `includes/class-some-class.php`, the WordPress file naming.
 */
final class Autoloader {

	/**
	 * Registers the loader for the plugin's namespace.
	 *
	 * Side effects: one `spl_autoload_register` call. A class outside the `Taggor` namespace, or
	 * one with no file, is left to the other loaders.
	 *
	 * @param string $directory Absolute path of the folder that holds the class files.
	 */
	public static function register( string $directory ): void {
		spl_autoload_register(
			static function ( string $class_name ) use ( $directory ): void {
				$file = self::file_of( $class_name );
				if ( null !== $file && is_readable( $directory . '/' . $file ) ) {
					require_once $directory . '/' . $file;
				}
			}
		);
	}

	/**
	 * The file name of a class of this plugin.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return string|null `class-<name>.php`, or null for a class of another namespace or a
	 *                     nested one (the plugin has a flat namespace).
	 */
	public static function file_of( string $class_name ): ?string {
		$prefix = __NAMESPACE__ . '\\';
		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return null;
		}
		$name = substr( $class_name, strlen( $prefix ) );
		if ( 1 !== preg_match( '/^[A-Za-z][A-Za-z0-9_]*$/D', $name ) ) {
			return null;
		}
		return 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
	}
}
