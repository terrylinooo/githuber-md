<?php
/**
 * Plugin Name:       WP Githuber MD
 * Plugin URI:        https://github.com/terrylinooo/githuber-md
 * Description:       An all-in-one Markdown plugin for your WordPress sites.
 * Version:           2.0.1
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Author:            Terry Lin
 * Author URI:        https://terryl.in/
 * License:           GPL 3.0
 * License URI:       http://www.gnu.org/licenses/gpl-3.0.txt
 * Text Domain:       wp-githuber-md
 * Domain Path:       /languages
 *
 * Issues and feature requests: https://github.com/terrylinooo/githuber-md/issues
 *
 * This file is parsed before the version check, so it uses PHP 5.6 syntax only.
 *
 * @package Githuber
 */

defined( 'ABSPATH' ) || exit;

define( 'GITHUBER_PLUGIN_NAME', plugin_basename( __FILE__ ) );
define( 'GITHUBER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GITHUBER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GITHUBER_PLUGIN_PATH', __FILE__ );
define( 'GITHUBER_PLUGIN_LANGUAGE_PACK', dirname( plugin_basename( __FILE__ ) ) . '/languages' );
define( 'GITHUBER_PLUGIN_VERSION', '2.0.1' );
define( 'GITHUBER_PLUGIN_TEXT_DOMAIN', 'wp-githuber-md' );

require_once GITHUBER_PLUGIN_DIR . 'src/class-autoloader.php';
require_once GITHUBER_PLUGIN_DIR . 'src/functions.php';
require_once GITHUBER_PLUGIN_DIR . 'src/deprecated.php';

Githuber\Autoloader::register();

register_activation_hook( __FILE__, array( 'Githuber\Lifecycle', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Githuber\Lifecycle', 'deactivate' ) );

$githuber_requirements = new Githuber\Requirements();
$githuber_requirements->register_notices( new Githuber\Settings() );

if ( $githuber_requirements->is_met() ) {
	require_once GITHUBER_PLUGIN_DIR . 'vendor-prefixed/autoload.php';

	$githuber_plugin = new Githuber\Plugin();
	$githuber_plugin->boot();
}

unset( $githuber_requirements );
