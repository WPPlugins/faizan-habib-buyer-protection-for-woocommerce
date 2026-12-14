<?php
/**
 * Plugin Name:          Premium Buyer Protection for WooCommerce
 * Plugin URI:           https://github.com/FaizanHabib/Premium-Buyer-Protection-for-WooCommerce
 * Description:          Add a customizable Premium Buyer Protection checkbox to WooCommerce Cart and Checkout pages with instant AJAX total updates, responsive typography, and flexible positioning.
 * Version:              1.0.2
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Author:               Faizan Habib
 * Author URI:           https://faizanhabib.com
 * License:              GPLv2 or later
 * License URI:          https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:          faizan-habib-buyer-protection-for-woocommerce
 * Domain Path:          /languages
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.0
 * WC tested up to:      9.6
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PBPWC_VERSION', '1.0.1' );
define( 'PBPWC_PLUGIN_FILE', __FILE__ );
define( 'PBPWC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PBPWC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Declare WooCommerce HPOS & Cart/Checkout Blocks compatibility.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

require_once PBPWC_PLUGIN_DIR . 'includes/class-pbpwc-settings.php';
require_once PBPWC_PLUGIN_DIR . 'includes/class-pbpwc-frontend.php';

function pbpwc_init_plugin() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'pbpwc_woocommerce_missing_notice' );
		return;
	}

	PBPWC_Settings::get_instance();
	PBPWC_Frontend::get_instance();
}
add_action( 'plugins_loaded', 'pbpwc_init_plugin' );

function pbpwc_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>' . esc_html__( 'Premium Buyer Protection for WooCommerce requires WooCommerce to be installed and active.', 'premium-buyer-protection-for-woocommerce' ) . '</p></div>';
}

register_activation_hook( __FILE__, array( 'PBPWC_Settings', 'activate' ) );
