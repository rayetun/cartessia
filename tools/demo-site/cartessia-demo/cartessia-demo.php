<?php
/**
 * Plugin Name:       Cartessia Demo Site
 * Description:       Builds and guards the Cartessia demo store: products, the landing page, header, footer and blog. Used by the WordPress.org Live Preview and by cartessia.rayetun.com. Not for production stores.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce, cartessia
 * Author:            Rayetun
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cartessia-demo
 *
 * @package CartessiaDemo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CARTESSIA_DEMO_VERSION', '1.0.0' );
define( 'CARTESSIA_DEMO_DIR', plugin_dir_path( __FILE__ ) );
define( 'CARTESSIA_DEMO_URL', plugin_dir_url( __FILE__ ) );

/** Where the plugin and its source live, for links on the demo pages. */
define( 'CARTESSIA_DEMO_WPORG', 'https://wordpress.org/plugins/cartessia/' );
define( 'CARTESSIA_DEMO_PREVIEW', 'https://wordpress.org/plugins/cartessia/?preview=1' );
define( 'CARTESSIA_DEMO_SITE', 'https://cartessia.rayetun.com/' );
define( 'CARTESSIA_DEMO_GITHUB', 'https://github.com/rayetun/cartessia' );
define( 'CARTESSIA_DEMO_SUPPORT', 'https://wordpress.org/support/plugin/cartessia/' );

/**
 * Whether this is the public demo site (true) or the Live Preview sandbox (false).
 *
 * The public site sets this once on the Tools screen. Live Preview never does,
 * so it gets the sandbox wording: "Edit this page" instead of "Get it free".
 *
 * @return bool
 */
function cartessia_demo_is_public() {
	if ( defined( 'CARTESSIA_DEMO_PUBLIC' ) ) {
		return (bool) CARTESSIA_DEMO_PUBLIC;
	}
	return 'yes' === get_option( 'cartessia_demo_public', 'no' );
}

require_once CARTESSIA_DEMO_DIR . 'inc/blocks.php';
require_once CARTESSIA_DEMO_DIR . 'inc/store.php';
require_once CARTESSIA_DEMO_DIR . 'inc/pages.php';
require_once CARTESSIA_DEMO_DIR . 'inc/chrome.php';
require_once CARTESSIA_DEMO_DIR . 'inc/articles.php';
require_once CARTESSIA_DEMO_DIR . 'inc/journal.php';
require_once CARTESSIA_DEMO_DIR . 'inc/build.php';
require_once CARTESSIA_DEMO_DIR . 'inc/guard.php';
require_once CARTESSIA_DEMO_DIR . 'inc/front.php';

if ( is_admin() ) {
	require_once CARTESSIA_DEMO_DIR . 'inc/admin.php';
}
