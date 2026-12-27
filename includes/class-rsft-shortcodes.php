<?php
defined( 'ABSPATH' ) || exit;

/**
 * [merp_rate], [merp_convert]
 */
final class RSFT_Shortcodes {

	public static function init() {
		add_shortcode( 'merp_rate', array( __CLASS__, 'rate' ) );
		add_shortcode( 'merp_convert', array( __CLASS__, 'convert' ) );
	}

	private static function fmt( $n, $dec = 4 ) {
		$s = number_format( (float) $n, $dec, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
		$d = wc_get_price_decimal_separator();
		if ( false !== strpos( $s, $d ) ) {
			$s = rtrim( rtrim( $s, '0' ), $d );
		}
		return $s;
	}

	private static function hidden() {
		return RSFT_Converter::is_enabled() && RSFT_Visibility::window_active() && ! ( is_admin() && current_user_can( 'manage_woocommerce' ) );
	}

	public static function rate( $atts ) {
		$a = shortcode_atts(
			array(),
			$atts,
			'merp_rate'
		);
		if ( ! RSFT_Converter::is_enabled() ) {
			return '';
		}
		if ( self::hidden() ) {
			return RSFT_Visibility::hidden_html();
		}
		$from = RSFT_Settings::base_code();
		$c    = RSFT_Settings::currency( $from );
		if ( ! $c || empty( $c['enabled'] ) ) {
			return '';
		}
		$value = (float) $c['rate'];
		return '<span class="rsft-rate">' . esc_html( sprintf( '1 %1$s = %2$s %3$s', $from, self::fmt( $value ), get_woocommerce_currency() ) ) . '</span>';
	}

	public static function convert( $atts ) {
		$a = shortcode_atts(
			array( 'amount' => '0' ),
			$atts,
			'merp_convert'
		);
		if ( ! RSFT_Converter::is_enabled() ) {
			return '';
		}
		if ( self::hidden() ) {
			return RSFT_Visibility::hidden_html();
		}
		$from   = RSFT_Settings::base_code();
		$amount = RSFT_Settings::sanitize_decimal( $a['amount'], 0, RSFT_Settings::MAX_RATE, true );
		if ( '' === $amount ) {
			return '';
		}
		$v = RSFT_Converter::convert_amount( $amount, $from );
		return null === $v ? '' : '<span class="rsft-converted">' . wp_kses_post( wc_price( $v ) ) . '</span>';
	}
}
