<?php
/**
 * Plugin Name:       Taggor
 * Plugin URI:        https://taggor.dev/docs/platforms/wordpress/
 * Description:       Loads the snippet of your Taggor site and places Taggor components with a shortcode or a block.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            Taggor
 * Author URI:        https://taggor.dev/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taggor
 * Domain Path:       /languages
 *
 * The plugin's entry file: it only loads the classes and starts `Taggor\Plugin`.
 * Everything the plugin does is in `includes/`, one class per file; nothing runs at load time
 * besides registering hooks, so a failure of Taggor never reaches the site.
 *
 * @package Taggor
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/class-autoloader.php';

Taggor\Autoloader::register( __DIR__ . '/includes' );
Taggor\Plugin::boot( __FILE__ );
