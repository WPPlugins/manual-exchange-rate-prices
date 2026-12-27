<?php
defined( 'ABSPATH' ) || exit;

/**
 * Cart notices when rates change, and rate snapshots saved on orders.
 */
final class RSFT_Cart {

	public static function init() {
		add_action( 'woocommerce_add_to_cart', array( __CLASS__, 'remember_version' ) );
		add_action( 'woocommerce_before_cart', array( __CLASS__, 'maybe_notice' ) );
		add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'maybe_notice' ) );
		add_filter( 'render_block_woocommerce/cart', array( __CLASS__, 'block_notice' ), 10, 2 );
		add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'block_notice' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'snapshot_order' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( __CLASS__, 'snapshot_order_api' ), 20, 1 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'line_item_meta' ), 20, 3 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'order_box' ) );
	}

	private static function session() {
		return ( function_exists( 'WC' ) && WC()->session ) ? WC()->session : null;
	}

	public static function remember_version() {
		$s = self::session();
		if ( $s && RSFT_Converter::is_enabled() && ! $s->get( 'rsft_ver' ) ) {
			$s->set( 'rsft_ver', RSFT_Settings::data_version() );
		}
	}

	/** True once per rate change for a customer who has items in the cart. */
	private static function notice_due() {
		$s = self::session();
		if ( ! $s || ! RSFT_Converter::is_enabled() || ! RSFT_Settings::get( 'cart_notice' ) ) {
			return false;
		}
		$seen = (int) $s->get( 'rsft_ver' );
		$now  = RSFT_Settings::data_version();
		$due  = $seen && $seen !== $now && WC()->cart && ! WC()->cart->is_empty() && ! RSFT_Visibility::window_active();
		$s->set( 'rsft_ver', $now );
		return (bool) $due;
	}

	private static function notice_text() {
		return __( 'Prices were updated since you added items to your cart. Your cart now shows the latest prices.', 'manual-exchange-rate-prices' );
	}

	/** Classic (shortcode) cart & checkout. */
	public static function maybe_notice() {
		if ( self::notice_due() ) {
			wc_add_notice( self::notice_text(), 'notice' );
		}
	}

	/** Block-based cart & checkout render no classic notices, so prepend a banner. */
	public static function block_notice( $content, $block ) {
		if ( self::notice_due() ) {
			return '<div class="woocommerce-info rsft-cart-notice" role="status">' . esc_html( self::notice_text() ) . '</div>' . $content;
		}
		return $content;
	}

	private static function build_snapshot() {
		$rates = array();
		if ( function_exists( 'WC' ) && WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $item ) {
				if ( empty( $item['data'] ) ) {
					continue;
				}
				$src = RSFT_Converter::source_for_product( $item['data'] );
				if ( '' === $src || isset( $rates[ $src ] ) ) {
					continue;
				}
				$c = RSFT_Settings::currency( $src );
				if ( $c ) {
					$rates[ $src ] = array(
						'rate'   => $c['rate'],
						'factor' => RSFT_Settings::num( RSFT_Converter::factor( $src ) ),
					);
				}
			}
		}
		return array(
			'time'    => time(),
			'version' => RSFT_Settings::data_version(),
			'target'  => get_woocommerce_currency(),
			'rates'   => $rates,
		);
	}

	public static function snapshot_order( $order ) {
		if ( ! RSFT_Converter::is_enabled() || ! $order instanceof WC_Order ) {
			return;
		}
		$snap = self::build_snapshot();
		if ( $snap['rates'] ) {
			$order->update_meta_data( '_rsft_snapshot', $snap );
		}
	}

	public static function snapshot_order_api( $order ) {
		if ( ! $order instanceof WC_Order || $order->get_meta( '_rsft_snapshot' ) ) {
			return;
		}
		self::snapshot_order( $order );
		if ( $order->get_id() ) {
			$order->save_meta_data();
		}
	}

	public static function line_item_meta( $item, $cart_item_key, $values ) {
		if ( ! RSFT_Converter::is_enabled() || empty( $values['data'] ) ) {
			return;
		}
		$src = RSFT_Converter::source_for_product( $values['data'] );
		if ( '' !== $src ) {
			$item->add_meta_data( '_rsft_src', $src, true );
			$item->add_meta_data( '_rsft_src_price', $values['data']->get_price( 'edit' ), true );
		}
	}

	public static function order_box( $order ) {
		$snap = $order instanceof WC_Order ? $order->get_meta( '_rsft_snapshot' ) : null;
		if ( ! is_array( $snap ) || empty( $snap['rates'] ) ) {
			return;
		}
		echo '<p class="form-field form-field-wide rsft-order-box"><strong>' . esc_html__( 'Exchange rates used:', 'manual-exchange-rate-prices' ) . '</strong><br>';
		foreach ( $snap['rates'] as $code => $r ) {
			echo esc_html( sprintf( '1 %1$s = %2$s %3$s', $code, $r['factor'], isset( $snap['target'] ) ? $snap['target'] : '' ) ) . '<br>';
		}
		if ( ! empty( $snap['time'] ) ) {
			echo '<small>' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $snap['time'] ) ) . '</small>';
		}
		echo '</p>';
	}
}
