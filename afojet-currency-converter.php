<?php
/**
 * Plugin Name:       Afojet Currency Converter
 * Plugin URI:        https://www.afojet.com/product/afojet-currency-converter
 * Description:       Show prices and take orders in several currencies with your own exchange rates, a currency switcher and a price filter that follows the selected currency.
 * Version:           1.0.1
 * Author:            Afojet Infotech
 * Author URI:        https://www.afojet.com
 * License:           GPLv3
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       afojet-currency-converter
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 7.0
 * WC tested up to:   10.2.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AFOJCC_VERSION', '1.0.1' );
define( 'AFOJCC_FILE', __FILE__ );
define( 'AFOJCC_PATH', plugin_dir_path( __FILE__ ) );
define( 'AFOJCC_URL', plugin_dir_url( __FILE__ ) );

require_once AFOJCC_PATH . 'includes/class-afojcc-settings.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-rates.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-context.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-converter.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-checkout.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-orders.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-switcher.php';
require_once AFOJCC_PATH . 'includes/class-afojcc-admin.php';
require_once AFOJCC_PATH . 'includes/compat/class-afojcc-compat-templatemela.php';

/**
 * Boot once WooCommerce is loaded.
 */
function afojcc_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'afojcc_missing_wc_notice' );
		return;
	}

	AFOJCC_Context::init();
	AFOJCC_Converter::init();
	AFOJCC_Checkout::init();
	AFOJCC_Orders::init();
	AFOJCC_Switcher::init();
	AFOJCC_Compat_TemplateMela::init();
	if ( is_admin() ) {
		AFOJCC_Admin::init();
	}

	do_action( 'afojcc_loaded' );
}
add_action( 'plugins_loaded', 'afojcc_boot', 20 );

/**
 * Admin notice shown when WooCommerce is not active.
 */
function afojcc_missing_wc_notice() {
	if ( current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Afojet Currency Converter needs WooCommerce. Please install and activate WooCommerce.', 'afojet-currency-converter' ) . '</p></div>';
	}
}

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);
