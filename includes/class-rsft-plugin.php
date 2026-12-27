<?php
defined( 'ABSPATH' ) || exit;

final class RSFT_Plugin {

	public static function init() {
		RSFT_Price_Hooks::init();
		RSFT_Visibility::init();
		RSFT_Cart::init();
		RSFT_Shortcodes::init();

		RSFT_Admin::init();

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'front_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( RSFT_FILE ), array( __CLASS__, 'action_links' ) );
	}

	public static function front_assets() {
		if ( RSFT_Converter::is_enabled() ) {
			wp_enqueue_style( 'rsft-front', RSFT_URL . 'assets/css/front.css', array(), RSFT_VERSION );
		}
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( RSFT_Admin::url() ) . '">' . esc_html__( 'Settings', 'manual-exchange-rate-prices' ) . '</a>' );
		if ( rsft_has_pro_page() ) {
			$links['rsft_pro'] = '<a href="' . esc_url( rsft_pro_url() ) . '" target="_blank" rel="noopener" style="color:#b45309;font-weight:600">' . esc_html__( 'Go Pro', 'manual-exchange-rate-prices' ) . '</a>';
		}
		return $links;
	}
}
