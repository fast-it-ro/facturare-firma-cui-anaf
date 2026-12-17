<?php
/**
 * Plugin Name:       Facturare pe firmă cu CUI din ANAF for WooCommerce
 * Plugin URI:        https://mentorsync.ro/date-firme
 * Plugin ID:         did:plc:npccvkseno4at5qadymqyyd4
 * Description:       Romanian company lookup for WooCommerce checkout: the customer types the CUI, and the company name, trade register number and registered address are filled in from ANAF's public service. Wrong CUIs and dissolved companies are refused.
 * Version:           1.2.4
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.9
 * WC tested up to:   11.3
 * Author:            MentorSync
 * Author URI:        https://mentorsync.ro/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       facturare-firma-cui-anaf
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'MENTORSYNC_CUI_VERSION', '1.2.4' );
define( 'MENTORSYNC_CUI_URL', plugin_dir_url( __FILE__ ) );

require_once __DIR__ . '/includes/class-anaf.php';
require_once __DIR__ . '/includes/class-checkout.php';

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

// The Romanian translation ships with the plugin, so Romanian shops have it before translate.wordpress.org does.
add_action(
	'init',
	function () {
		load_plugin_textdomain( 'facturare-firma-cui-anaf', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( class_exists( 'WooCommerce' ) ) {
			MentorSync_CUI_Checkout::init();
		}
	}
);
