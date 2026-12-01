<?php
/**
 * Runs when the plugin is deleted from the Plugins screen: removes every option,
 * transient and post meta value the plugin stored, on every site of a network.
 *
 * @package Taggor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/includes/class-autoloader.php';

Taggor\Autoloader::register( __DIR__ . '/includes' );
Taggor\Uninstaller::run();
