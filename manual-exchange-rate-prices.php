<?php
/**
 * Plugin Name:       Manual Exchange Rate Prices
 * Description:       Enter product prices in one currency (e.g. USD) and show them in your store currency (e.g. EGP) at an exchange rate you set yourself. Hide prices while you update the rate.
 * Version:           1.0.1
 * Author:            Ahmed Adel
 * Author URI:        https://ahmedbuild.vercel.app/
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       manual-exchange-rate-prices
 * WC requires at least: 7.0
 * WC tested up to:   11.3
 */

defined( 'ABSPATH' ) || exit;

/* If Manual Exchange Rate Prices Pro is active, it replaces this free version. */
$rsft_active = (array) get_option( 'active_plugins', array() );
if ( is_multisite() ) {
	$rsft_active = array_merge( $rsft_active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
}
if ( in_array( 'manual-exchange-rate-prices-pro/manual-exchange-rate-prices-pro.php', $rsft_active, true ) ) {
	return;
}
unset( $rsft_active );

define( 'RSFT_LITE', true );
define( 'RSFT_VERSION', '1.0.1' );
define( 'RSFT_FILE', __FILE__ );
define( 'RSFT_DIR', plugin_dir_path( __FILE__ ) );
define( 'RSFT_URL', plugin_dir_url( __FILE__ ) );

/**
 * Link to the separate Pro plugin (shown only inside this plugin's own settings screens).
 * Set it to an empty string, or use the "rsft_pro_url" filter, to hide every upgrade link.
 */
function rsft_pro_url() {
	return (string) apply_filters( 'rsft_pro_url', 'https://justice6.gumroad.com/l/manual-exchange-rate-pro' );
}

/** True when a Pro page address has been configured. */
function rsft_has_pro_page() {
	return '' !== rsft_pro_url();
}

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', RSFT_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', RSFT_FILE, true );
		}
	}
);

register_activation_hook( RSFT_FILE, 'rsft_lite_activate' );

function rsft_lite_activate() {
	if ( false === get_option( 'rsft_settings' ) ) {
		require_once RSFT_DIR . 'includes/class-rsft-settings.php';
		add_option( 'rsft_settings', RSFT_Settings::defaults(), '', true );
		add_option( 'rsft_version', 1, '', true );
	}
	set_transient( 'rsft_activated', 1, 60 );
}

add_action( 'plugins_loaded', 'rsft_lite_boot', 20 );

function rsft_lite_boot() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function () {
				if ( current_user_can( 'activate_plugins' ) ) {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Manual Exchange Rate Prices requires WooCommerce to be installed and active.', 'manual-exchange-rate-prices' ) . '</p></div>';
				}
			}
		);
		return;
	}
	foreach ( array( 'settings', 'converter', 'visibility', 'price-hooks', 'cart', 'shortcodes', 'admin', 'plugin' ) as $file ) {
		require_once RSFT_DIR . 'includes/class-rsft-' . $file . '.php';
	}
	RSFT_Plugin::init();
}
